<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Config\Application\Service\StructureBuilder;
use Cosmos\Config\Domain\Exception\UnknownSetting;
use Cosmos\Config\Domain\Structure\Section;
use Cosmos\Config\Domain\Structure\SettingsStructure;
use Cosmos\Framework\Acl\Authorization;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final readonly class SettingsController
{
    public function __construct(
        private StructureBuilder $structure,
        private Authorization $authorization,
    ) {}

    public function edit(?string $section = null): Page|RedirectResponse
    {
        $structure = $this->allowedStructure();
        $current = $section === null ? $structure->firstSection() : $this->section($structure, $section);
        abort_if($current === null, 404);

        return AdminPage::make('admin_config_edit', $current->label, 'Cosmos_Config::config')
            ->with(['structure' => $structure, 'section' => $current, 'subtitle' => __('Values marked "Default" come from the modules and change with them.')]);
    }

    public function save(Request $request, string $section, SaveSettings $save, Messages $messages): RedirectResponse
    {
        $current = $this->section($this->allowedStructure(), $section);

        $values = [];
        foreach ((array) $request->input('groups', []) as $group => $fields) {
            foreach ((array) $fields as $field => $value) {
                $values["{$group}/{$field}"] = $value;
            }
        }
        $inherit = [];
        foreach ((array) $request->input('inherit', []) as $group => $fields) {
            foreach (array_keys(array_filter((array) $fields)) as $field) {
                $inherit[] = "{$group}/{$field}";
            }
        }

        try {
            $changed = $save->handle($current->id, $values, $inherit);
        } catch (ValidationException $e) {
            $errors = [];
            foreach ($e->errors() as $key => $list) {
                $errors['groups.'.$key] = $list;
            }
            throw ValidationException::withMessages($errors);
        }

        $changed === []
            ? $messages->notice(__('Nothing to save – no setting changed.'))
            : $messages->success(trans_choice('{1} Saved 1 setting.|[2,*] Saved :count settings.', count($changed), ['count' => count($changed)]));

        return redirect()->route('admin.config.edit', $current->id);
    }

    private function allowedStructure(): SettingsStructure
    {
        return $this->structure->get()->filter(fn (Section $s) => $this->authorization->isAllowed($s->acl));
    }

    private function section(SettingsStructure $structure, string $id): Section
    {
        try {
            return $structure->section($id);
        } catch (UnknownSetting) {
            abort(404);
        }
    }
}
