<link rel="stylesheet" href="/css/invoice-refusal-reasons.css?v=inline-editor">
<dialog id="companyReasonSettings" class="company-reason-settings" aria-labelledby="companyReasonSettingsTitle"
        data-token="<?php echo htmlspecialchars(voovi_schet_form_token('invoice-refusal-reasons', $refusalSettingsUser), ENT_QUOTES, 'UTF-8'); ?>">
    <header class="company-reason-settings-header">
        <h2 id="companyReasonSettingsTitle">Причины отказа</h2>
        <button type="button" class="company-reason-settings-close" aria-label="Закрыть" data-reason-tooltip="Закрыть" autofocus>×</button>
    </header>
    <div class="company-reason-settings-body">
        <div class="company-reason-tabs" role="tablist" aria-label="Статус причины">
            <button type="button" role="tab" id="companyReasonActive" aria-controls="companyReasonList" aria-selected="true">Активные</button>
            <button type="button" role="tab" id="companyReasonArchive" aria-controls="companyReasonList" aria-selected="false" tabindex="-1">Архив</button>
        </div>
        <section id="companyReasonList" role="tabpanel" aria-labelledby="companyReasonActive">
            <div class="company-reason-editor-home">
                <button type="button" class="company-reason-add" data-reason-tooltip="Добавить причину" hidden>
                    <span class="glyphicon glyphicon-plus" aria-hidden="true"></span> Добавить причину
                </button>
                <form class="company-reason-editor" hidden>
                    <label class="sr-only" for="companyRefusalReasonName">Название причины</label>
                    <input id="companyRefusalReasonName" class="form-control" name="name" maxlength="200" placeholder="Название причины" required>
                    <div class="company-reason-item-actions">
                        <button type="button" class="company-reason-icon-button company-reason-editor-cancel" aria-label="Отмена" data-reason-tooltip="Отмена">
                            <span class="glyphicon glyphicon-remove" aria-hidden="true"></span>
                        </button>
                        <button type="submit" class="company-reason-icon-button company-reason-save" aria-label="Сохранить" data-reason-tooltip="Сохранить">
                            <span class="glyphicon glyphicon-ok" aria-hidden="true"></span>
                        </button>
                    </div>
                </form>
            </div>
            <p class="company-reason-error" role="alert" hidden></p>
            <p class="company-reason-status" role="status"></p>
            <ul class="company-reason-items"></ul>
        </section>
    </div>
</dialog>
<script src="/js/invoice-refusal-reasons.js?v=inline-editor"></script>
