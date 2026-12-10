<?php

declare(strict_types=1);

namespace App\Extensions\Translations\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;
use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Core\Extensions\Manager\ExtensionManager;
use App\Core\Extensions\Translations\ExtensionTranslatableInterface;
use App\Core\Translations\Services\TranslationRepository;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Searches enabled extension translation module, group, and key labels only.
 */
final class TranslationsAdminSearchProvider implements AdminSearchProviderInterface
{
    private const MAX_LOCALES_PER_MODULE = 10;

    private const MAX_GROUP_FILES_TO_SCAN = 100;

    public function __construct(
        private readonly ExtensionManager $extensions,
        private readonly TranslationRepository $translations,
    ) {
    }

    /**
     * Return translation labels without matching or returning translation values.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array
    {
        if (! $user->can('translations.strings.view')) {
            return [];
        }

        $results = [];
        $groupsScanned = 0;

        foreach ($this->extensions->enabled() as $extension) {
            if (! $extension instanceof ExtensionTranslatableInterface) {
                continue;
            }

            $module = $extension->manifest()->id;
            $modulePath = $extension->translationsPath();

            if (Str::contains($module, $query, true)) {
                $results[] = new AdminSearchResult(
                    type: 'translation_module',
                    id: 'translation-module:' . $module,
                    label: $module,
                    destination: '/admin/translations',
                    metadata: ['module' => $module],
                );

                if (count($results) >= $limit) {
                    return $results;
                }
            }

            $locales = $this->translations->availableLocales($modulePath);
            sort($locales);

            foreach (array_slice($locales, 0, self::MAX_LOCALES_PER_MODULE) as $locale) {
                $groups = $this->translations->availableGroups($modulePath, $locale);
                sort($groups);

                foreach ($groups as $group) {
                    if ($groupsScanned >= self::MAX_GROUP_FILES_TO_SCAN) {
                        return $results;
                    }

                    $groupsScanned++;

                    if (Str::contains($group, $query, true)) {
                        $results[] = new AdminSearchResult(
                            type: 'translation_group',
                            id: 'translation-group:' . $module . ':' . $locale . ':' . $group,
                            label: $group,
                            destination: '/admin/translations',
                            metadata: ['module' => $module, 'group' => $group, 'locale' => $locale],
                        );

                        if (count($results) >= $limit) {
                            return $results;
                        }
                    }

                    foreach (array_keys($this->translations->readGroup($modulePath, $locale, $group)) as $key) {
                        if (! Str::contains($key, $query, true)) {
                            continue;
                        }

                        $results[] = new AdminSearchResult(
                            type: 'translation_key',
                            id: 'translation-key:' . $module . ':' . $locale . ':' . $group . ':' . $key,
                            label: $key,
                            destination: '/admin/translations',
                            metadata: ['module' => $module, 'group' => $group, 'locale' => $locale],
                        );

                        if (count($results) >= $limit) {
                            return $results;
                        }
                    }
                }
            }
        }

        return $results;
    }
}
