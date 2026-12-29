{{-- Ekleme ve düzenleme için ortak form. Aynı anda yalnızca bir tanesi DOM'dadır. --}}
<form class="grid gap-3" @submit.prevent="saveMemory()" novalidate>
    <div>
        <label class="field-label" for="memory-note">Not</label>
        <textarea id="memory-note" class="input min-h-28 resize-y" x-model="form.note" maxlength="10000" @input="form.errors.note = ''" :aria-invalid="!!form.errors.note" x-init="$nextTick(() => $el.focus({ preventScroll: true }))"></textarea>
        <p class="field-error" x-show="form.errors.note" x-text="form.errors.note"></p>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="field-label" for="memory-title">Başlık <span class="font-normal text-muted">(isteğe bağlı)</span></label>
            <input id="memory-title" type="text" class="input" x-model="form.title" maxlength="150" @input="form.errors.title = ''" :aria-invalid="!!form.errors.title">
            <p class="field-error" x-show="form.errors.title" x-text="form.errors.title"></p>
        </div>
        <div>
            <label class="field-label" for="memory-date">Tarih <span class="font-normal text-muted">(isteğe bağlı)</span></label>
            <input id="memory-date" type="date" class="input" min="1900-01-02" :max="today" x-model="form.visited_at" @input="form.errors.visited_at = ''" :aria-invalid="!!form.errors.visited_at">
            <p class="field-error" x-show="form.errors.visited_at" x-text="form.errors.visited_at"></p>
        </div>
    </div>

    <p class="field-error" x-show="form.errors.form" x-text="form.errors.form" role="alert"></p>

    <div class="flex items-center gap-3">
        <button type="submit" class="btn btn-primary" :disabled="busy" x-text="saveLabel"></button>
        <button type="button" class="btn btn-quiet" :disabled="busy" @click="discardForm()">Vazgeç</button>
    </div>
</form>
