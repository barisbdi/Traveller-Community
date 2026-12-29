<button type="button" class="author min-w-0" @click="openProfile('{{ $member->username }}')" title="Profili aç">
    @include('partials.avatar')
    <span class="truncate">{{ '@'.$member->username }}</span>
</button>
