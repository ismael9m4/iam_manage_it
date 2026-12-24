@php
    $isCompany = old('tax_id', $organization->tax_id ?? null) !== null;
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700">Nombre *</label>
        <input id="name" name="name" value="{{ old('name', $organization->name ?? '') }}" required
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm" placeholder="Razón social">
        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="trade_name" class="block text-sm font-medium text-gray-700">Nombre comercial</label>
        <input id="trade_name" name="trade_name" value="{{ old('trade_name', $organization->trade_name ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('trade_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="tax_id" class="block text-sm font-medium text-gray-700">CUIT</label>
        <input id="tax_id" name="tax_id" value="{{ old('tax_id', $organization->tax_id ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm" maxlength="32" placeholder="20-00000000-0">
        @error('tax_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="logo_path" class="block text-sm font-medium text-gray-700">Logo (ruta)</label>
        <input id="logo_path" name="logo_path" value="{{ old('logo_path', $organization->logo_path ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('logo_path') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="phone" class="block text-sm font-medium text-gray-700">Teléfono</label>
        <input id="phone" name="phone" value="{{ old('phone', $organization->phone ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $organization->email ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="website" class="block text-sm font-medium text-gray-700">Sitio web</label>
        <input id="website" type="url" name="website" value="{{ old('website', $organization->website ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('website') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-gray-700">Dirección</label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-1">
            <input name="address_street" value="{{ old('address_street', $organization->address_street ?? '') }}" placeholder="Calle y número"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
            <input name="address_city" value="{{ old('address_city', $organization->address_city ?? '') }}" placeholder="Ciudad"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
            <input name="address_postal_code" value="{{ old('address_postal_code', $organization->address_postal_code ?? '') }}" placeholder="CP"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
            <input name="address_province" value="{{ old('address_province', $organization->address_province ?? '') }}" placeholder="Provincia"
                   class="rounded border border-gray-300 px-3 py-2 text-sm">
            <input name="address_country" value="{{ old('address_country', $organization->address_country ?? 'AR') }}" placeholder="País (ISO 3166-1 alpha-2)"
                   class="rounded border border-gray-300 px-3 py-2 text-sm" maxlength="2">
        </div>
        @error('address_street') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        @error('address_city') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        @error('address_country') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="legal_text_invoice" class="block text-sm font-medium text-gray-700">Texto legal facturas</label>
        <textarea id="legal_text_invoice" name="legal_text_invoice" rows="2"
                  class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('legal_text_invoice', $organization->legal_text_invoice ?? '') }}</textarea>
        @error('legal_text_invoice') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="legal_text_budget" class="block text-sm font-medium text-gray-700">Texto legal presupuestos</label>
        <textarea id="legal_text_budget" name="legal_text_budget" rows="2"
                  class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('legal_text_budget', $organization->legal_text_budget ?? '') }}</textarea>
        @error('legal_text_budget') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="legal_text_warranty" class="block text-sm font-medium text-gray-700">Texto legal garantías</label>
        <textarea id="legal_text_warranty" name="legal_text_warranty" rows="2"
                  class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">{{ old('legal_text_warranty', $organization->legal_text_warranty ?? '') }}</textarea>
        @error('legal_text_warranty') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="qr_public_contact" class="block text-sm font-medium text-gray-700">QR contacto público</label>
        <input id="qr_public_contact" name="qr_public_contact" value="{{ old('qr_public_contact', $organization->qr_public_contact ?? '') }}"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2 text-sm">
        @error('qr_public_contact') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="active" value="1"
                   @checked(old('active', $organization->active ?? true))
                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            Organización activa
        </label>
        <p class="text-xs text-gray-500 mt-1">Solo puede haber UNA organización activa: activar esta desactiva las demás (marca de documentos/stickers/QR).</p>
        @error('active') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
</div>