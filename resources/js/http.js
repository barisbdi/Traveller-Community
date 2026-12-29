const csrf = document.querySelector('meta[name="csrf-token"]').content;

export class HttpError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

const messages = {
    401: 'Oturumun kapandı. Sayfayı yenileyip tekrar giriş yap.',
    404: 'Bu kayıt artık yok.',
    419: 'Oturumun zaman aşımına uğradı. Sayfayı yenile.',
    429: 'Çok hızlı denedin. Biraz bekleyip tekrar dene.',
};

/** JSON isteği gönderir; başarısızlıkta alan hatalarını da taşıyan HttpError fırlatır. */
export async function request(method, url, body) {
    let response;

    try {
        response = await fetch(url, {
            method,
            body: body && JSON.stringify(body),
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
        });
    } catch {
        throw new HttpError(0, 'Sunucuya ulaşılamadı. Bağlantını kontrol edip tekrar dene.');
    }

    const data = await response.json().catch(() => null);

    if (response.ok) return data;

    const errors = Object.fromEntries(
        Object.entries(data?.errors ?? {}).map(([key, list]) => [key, list[0]]),
    );

    throw new HttpError(
        response.status,
        messages[response.status] ?? Object.values(errors)[0] ?? 'Bir sorun oluştu. Tekrar dene.',
        errors,
    );
}
