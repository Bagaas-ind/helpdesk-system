<form method="POST" action="{{ route('locale') }}" class="lang-switch btn-group" role="group" aria-label="{{ __('messages.nav.language') }}">
    @csrf
    <button type="submit" name="locale" value="id" class="btn btn-sm {{ app()->getLocale() === 'id' ? 'btn-navy' : 'btn-outline-secondary' }}">ID</button>
    <button type="submit" name="locale" value="en" class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-navy' : 'btn-outline-secondary' }}">EN</button>
</form>
