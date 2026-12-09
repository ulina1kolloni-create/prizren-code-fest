<?php

namespace App\Http\Controllers;

use App\Services\PlatformInsightsDateRange;
use App\Services\PlatformInsightsException;
use App\Services\PlatformInsightsService;
use App\Services\UnsupportedAnalyticsQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminInsightsController extends Controller
{
    public function insights(
        Request $request,
        PlatformInsightsService $insights,
        PlatformInsightsDateRange $dateRange,
    ): JsonResponse {
        abort_unless($request->user()->hasAdminPermission('dashboard'), 403);
        [$from, $to] = $dateRange->fromRequest($request);

        try {
            $result = $insights->generateInsights(
                $insights->dashboard($from, $to, app()->getLocale()),
                app()->getLocale(),
            );
        } catch (PlatformInsightsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json($result);
    }

    public function chat(
        Request $request,
        PlatformInsightsService $insights,
        PlatformInsightsDateRange $dateRange,
    ): JsonResponse {
        abort_unless($request->user()->hasAdminPermission('dashboard'), 403);
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:500'],
        ]);
        [$from, $to] = $dateRange->fromRequest($request);

        try {
            $answer = $insights->answerQuestion(
                trim(strip_tags($data['question'])),
                $from,
                $to,
                $data['history'] ?? [],
                app()->getLocale(),
            );
        } catch (UnsupportedAnalyticsQuestion $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (PlatformInsightsException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json($answer);
    }

    public function export(
        Request $request,
        PlatformInsightsService $insights,
        PlatformInsightsDateRange $dateRange,
    ): StreamedResponse {
        abort_unless($request->user()->hasAdminPermission('reports'), 403);
        [$from, $to] = $dateRange->fromRequest($request);
        $data = $insights->dashboard($from, $to, app()->getLocale());

        return response()->streamDownload(function () use ($data): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $writeRow = function (array $row) use ($output): void {
                fputcsv($output, array_map($this->safeCsvCell(...), $row));
            };
            $writeRow(['Category', 'Metric', 'Value', 'Period']);
            $period = $data['filters']['from'].' to '.$data['filters']['to'];

            foreach ([
                ['Lawyer accounts', 'Total', $data['metrics']['lawyers']['accounts']],
                ['Lawyer accounts', 'Active', $data['metrics']['lawyers']['active_accounts']],
                ['Lawyer accounts', 'Inactive', $data['metrics']['lawyers']['inactive_accounts']],
                ['Lawyer profiles', 'Total', $data['metrics']['lawyers']['profiles']],
                ['Lawyer profiles', 'Publicly available', $data['metrics']['lawyers']['available_profiles']],
                ['Lawyer applications', 'Pending review', $data['metrics']['lawyers']['pending_applications']],
                ['Clients', 'Total', $data['metrics']['clients']['total']],
                ['Clients', 'Active', $data['metrics']['clients']['active']],
                ['Clients', 'Inactive', $data['metrics']['clients']['inactive']],
                ['Clients', 'Active in period (booking requests)', $data['metrics']['clients']['active_in_period']],
                ['Accounts', 'Lawyers per client', $data['metrics']['lawyer_client_ratio'] ?? 'Not available'],
                ['Bookings', 'Total', $data['metrics']['bookings']['total']],
                ['Bookings', 'Pending', $data['metrics']['bookings']['pending']],
                ['Bookings', 'Accepted', $data['metrics']['bookings']['accepted']],
                ['Bookings', 'Completed', $data['metrics']['bookings']['completed']],
                ['Bookings', 'Cancelled or declined', $data['metrics']['bookings']['cancelled']],
            ] as [$category, $metric, $value]) {
                $writeRow([$category, $metric, $value, $period]);
            }
            foreach (['registrations' => 'Platform registrations', 'bookings' => 'Booking requests'] as $metric => $label) {
                $growth = $data['metrics']['growth'][$metric];
                $writeRow(['Period comparison', $label.' change', $growth['change'], $period]);
                $writeRow(['Period comparison', $label.' previous period', $growth['previous'], $period]);
                $writeRow(['Period comparison', $label.' selected period', $growth['current'], $period]);
            }

            foreach ($data['monthly'] as $month) {
                foreach (['users', 'lawyers', 'clients', 'appointments', 'active_clients'] as $metric) {
                    $writeRow(['Monthly trend', $month['label'].' '.$metric, $month[$metric], $period]);
                }
            }
            foreach ($data['specializations'] as $specialization) {
                $writeRow([
                    'Specialization',
                    $specialization['name'],
                    'profiles='.$specialization['lawyers'].'; available='.$specialization['available_lawyers'].'; bookings='.$specialization['requests'].'; previous_period_bookings='.$specialization['previous_requests'],
                    $period,
                ]);
            }
            foreach ($data['locations'] as $location) {
                $writeRow(['Location', $location['name'], $location['lawyers'], $period]);
            }

            fclose($output);
        }, 'platform-insights-'.$data['filters']['from'].'-'.$data['filters']['to'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCsvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+\-@]/u', $cell) ? "'".$cell : $cell;
    }
}
