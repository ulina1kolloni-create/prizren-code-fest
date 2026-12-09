import json
import sys

import argostranslate.translate


def main():
    request = json.load(sys.stdin)
    source_language = request["source_language"]
    target_language = request["target_language"]
    translations = []

    for item in request["texts"]:
        translations.append(
            {
                "id": item["id"],
                "text": argostranslate.translate.translate(
                    item["text"],
                    source_language,
                    target_language,
                ),
            }
        )

    json.dump(
        {"translations": translations},
        sys.stdout,
    )


if __name__ == "__main__":
    main()
