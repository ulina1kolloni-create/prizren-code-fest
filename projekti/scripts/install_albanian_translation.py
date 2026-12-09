import argostranslate.package
import argostranslate.translate


def main():
    argostranslate.package.update_package_index()
    available_packages = argostranslate.package.get_available_packages()

    for source_language, target_language in (("en", "sq"), ("sq", "en")):
        installed_languages = argostranslate.translate.get_installed_languages()
        installed_source = next(
            (language for language in installed_languages if language.code == source_language),
            None,
        )
        if installed_source and any(
            translation.to_lang.code == target_language
            for translation in installed_source.translations_from
        ):
            print(f"{source_language}-to-{target_language} translation is already installed.")
            continue

        package = next(
            (
                package
                for package in available_packages
                if package.from_code == source_language
                and package.to_code == target_language
            ),
            None,
        )
        if package is None:
            raise RuntimeError(
                f"No offline {source_language}-to-{target_language} translation package is available."
            )

        package_path = package.download()
        argostranslate.package.install_from_path(package_path)
        print(f"Installed the offline {source_language}-to-{target_language} translation model.")


if __name__ == "__main__":
    main()
