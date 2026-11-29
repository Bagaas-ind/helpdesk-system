<form method="POST" action="{{ route('trial.store') }}" id="trial-registration-form">
    @csrf

    <div class="mb-3">
        <label for="full_name" class="form-label">Nama lengkap</label>
        <input
            id="full_name"
            type="text"
            name="full_name"
            value="{{ old('full_name') }}"
            autocomplete="name"
            maxlength="201"
            required
            placeholder="Contoh: Andi Pratama"
            class="form-control"
        >
        <input type="hidden" name="first_name" id="first_name" value="{{ old('first_name') }}">
        <input type="hidden" name="last_name" id="last_name" value="{{ old('last_name') }}">

        @error('full_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
        @error('first_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
        @error('last_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Email kerja</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            autocomplete="email"
            maxlength="255"
            required
            placeholder="nama@perusahaan.com"
            class="form-control"
        >
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="company_name" class="form-label">Nama perusahaan</label>
        <input
            id="company_name"
            type="text"
            name="company_name"
            value="{{ old('company_name') }}"
            autocomplete="organization"
            maxlength="255"
            required
            placeholder="Contoh: PT Solusi Digital Indonesia"
            class="form-control"
        >
        @error('company_name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="company_size" class="form-label">Ukuran perusahaan</label>
        <select
            id="company_size"
            name="company_size"
            required
            class="form-select"
        >
            <option value="">Pilih jumlah karyawan</option>
            <option value="">Pilih jumlah karyawan</option>
<option value="1-10" @selected(old('company_size') === '1-10')>1-10 karyawan</option>
<option value="11-50" @selected(old('company_size') === '11-50')>11-50 karyawan</option>
<option value="51-200" @selected(old('company_size') === '51-200')>51-200 karyawan</option>
<option value="201-500" @selected(old('company_size') === '201-500')>201-500 karyawan</option>
<option value="501+" @selected(old('company_size') === '501+')>Lebih dari 500 karyawan</option>
        </select>
        @error('company_size')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input
            id="password"
            type="password"
            name="password"
            autocomplete="new-password"
            required
            placeholder="Buat password yang kuat"
            class="form-control"
        >
        <div class="form-text">Gunakan password kuat sesuai ketentuan keamanan akun.</div>
        @error('password')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">Konfirmasi password</label>
        <input
            id="password_confirmation"
            type="password"
            name="password_confirmation"
            autocomplete="new-password"
            required
            placeholder="Ulangi password"
            class="form-control"
        >
    </div>

    <button type="submit" class="btn btn-hd w-100">
        Buat akun dan mulai trial
        <i class="bi bi-arrow-right ms-2"></i>
    </button>

    <div class="trial-secure-note mt-3">
        <i class="bi bi-shield-lock"></i>
        Data pendaftaran Anda diproses secara aman.
    </div>

    <p class="text-center text-secondary small mt-3 mb-0">
        Dengan mendaftar, Anda menyetujui ketentuan penggunaan dan kebijakan privasi layanan.
    </p>
</form>

@push('scripts')
<script>
(function () {
    const form = document.getElementById('trial-registration-form');
    const fullNameInput = document.getElementById('full_name');
    const firstNameInput = document.getElementById('first_name');
    const lastNameInput = document.getElementById('last_name');

    if (!form || !fullNameInput || !firstNameInput || !lastNameInput) {
        console.error('Trial form: elemen nama tidak ditemukan.');
        return;
    }

    function splitFullName() {
        const parts = fullNameInput.value.trim().split(/\s+/).filter(Boolean);

        firstNameInput.value = parts.shift() || '';
        lastNameInput.value = parts.join(' ');
    }

    fullNameInput.addEventListener('input', splitFullName);

    form.addEventListener('submit', function () {
        splitFullName();
    });

    splitFullName();
})();
</script>
@endpush

