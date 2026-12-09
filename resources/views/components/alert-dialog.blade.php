<dialog
    class="alert-dialog"
    role="alertdialog"
    aria-labelledby="global-alert-dialog-title"
    aria-describedby="global-alert-dialog-description"
    data-global-alert-dialog
>
    <div class="alert-dialog-header">
        <span class="alert-dialog-media" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4" />
                <path d="M12 16h.01" />
            </svg>
        </span>
        <div>
            <h2 id="global-alert-dialog-title">Are you sure?</h2>
            <p id="global-alert-dialog-description">Do you want to continue with this action?</p>
        </div>
    </div>
    <div class="alert-dialog-footer">
        <button class="button button-light" type="button" data-alert-dialog-cancel autofocus>Cancel</button>
        <button class="button button-primary" type="button" data-alert-dialog-confirm>Continue</button>
    </div>
</dialog>
