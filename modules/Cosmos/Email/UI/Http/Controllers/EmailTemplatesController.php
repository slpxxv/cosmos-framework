<?php

declare(strict_types=1);

namespace Cosmos\Email\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Email\Application\Service\EmailCatalog;
use Cosmos\Email\Application\Service\EmailSender;
use Cosmos\Email\Domain\Model\EmailDefinition;
use Cosmos\Email\Domain\Model\EmailOverride;
use Cosmos\Email\Domain\Repository\EmailOverrideRepository;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final readonly class EmailTemplatesController
{
    private const string MENU = 'Cosmos_Email::templates';

    public function __construct(
        private Messages $messages,
        private EmailCatalog $catalog,
        private EmailOverrideRepository $overrides,
    ) {}

    public function index(): Page
    {
        $emails = [];
        foreach ($this->catalog->all() as $code => $email) {
            $emails[] = ['email' => $email, 'edited' => $this->overrides->find($code) !== null];
        }

        return AdminPage::make('admin_email_templates_index', __('E-mail templates'), self::MENU)->with('emails', $emails);
    }

    public function edit(string $code): Page
    {
        $email = $this->definition($code);
        $override = $this->overrides->find($code);

        return AdminPage::make('admin_email_templates_edit', __($email->label), self::MENU)
            ->with(['email' => $email, 'override' => $override])
            ->tap(function (Layout $layout) use ($code, $override): void {
                $override === null
                    ? $layout->structure()->remove('email.reset')
                    : $layout->getBlock('email.reset')?->setData('url', route('admin.email-templates.destroy', $code));
                $layout->getBlock('email.test')?->setData('url', route('admin.email-templates.test', $code));
            });
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate(['subject' => ['required', 'string'], 'body' => ['required', 'string', 'max:20000']]);

        try {
            $this->overrides->save(EmailOverride::write($this->definition($code), $data['subject'], $data['body']));
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success(__('E-mail was saved.'));

        return redirect()->route('admin.email-templates.edit', $code);
    }

    public function destroy(string $code): RedirectResponse
    {
        $this->overrides->delete($this->definition($code)->code);
        $this->messages->success(__('The original text is used again.'));

        return redirect()->route('admin.email-templates.edit', $code);
    }

    public function test(Request $request, EmailSender $sender, string $code): RedirectResponse
    {
        $variables = [];
        foreach ($this->definition($code)->variables as $name) {
            $variables[$name] = "[{$name}]";
        }
        $to = (string) $request->user('admin')->email;

        try {
            $sender->send($code, $to, $variables);
            $this->messages->success(__('Test e-mail sent to :email.', ['email' => $to]));
        } catch (Throwable $e) {
            report($e);
            $this->messages->error(__('The test e-mail could not be sent: :error', ['error' => $e->getMessage()]));
        }

        return back();
    }

    private function definition(string $code): EmailDefinition
    {
        return $this->catalog->all()[$code] ?? abort(404);
    }
}
