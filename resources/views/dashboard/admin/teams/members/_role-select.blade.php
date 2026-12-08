<div class="mb-3">
    <label for="role" class="form-label">Team role</label>
    <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
        @foreach ($roles as $role)
            <option value="{{ $role->slug }}" @selected($selected === $role->slug)>{{ $role->name }}</option>
        @endforeach
    </select>
    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
