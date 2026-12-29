{{-- Tavsiyeyi yazan üye: küçük profil resmi ve kullanıcı adı. Dokununca profili açılır. --}}
<button type="button" class="author" @click="openProfile(item.username)" title="Profili aç">
    <span class="avatar avatar-sm" aria-hidden="true">
        <img :src="item.photo || null" :hidden="!item.photo" alt="">
        <span :hidden="!!item.photo" x-text="item.username.charAt(0).toUpperCase()"></span>
    </span>
    <span class="wrap-anywhere" x-text="`@${item.username}`"></span>
</button>
