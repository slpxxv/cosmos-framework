<dialog class="dialog" id="confirm-dialog">
    <form method="dialog">
        <p class="dialog__text" data-confirm-text></p>
        <div class="dialog__actions">
            <button value="cancel" class="btn btn--ghost">{{ __('Cancel') }}</button>
            <button value="ok" class="btn btn--primary" data-confirm-ok>{{ __('Confirm') }}</button>
        </div>
    </form>
</dialog>
