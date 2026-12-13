@extends('layouts.admin')

@section('title', 'Edit Produk Hasil Laut - Admin HasilLaut')

@section('content')
<div class="p-6 lg:p-10 max-w-5xl mx-auto">

    <!-- Breadcrumb -->
    <div class="mb-8 border-b border-gray-200 pb-6">
        <nav class="flex text-[13px] font-bold text-[#215E68] mb-3" aria-label="Breadcrumb">
            <a href="{{ route('admin.product.index') }}" class="hover:text-[#013137] transition">Katalog Produk</a>
            <span class="mx-2 text-gray-300">›</span>
            <span class="text-gray-400">Edit Produk</span>
        </nav>
        <h2 class="text-2xl lg:text-3xl font-extrabold text-[#013137] mb-2 tracking-tight">Edit Produk Hasil Laut</h2>
        <p class="text-[14px] text-gray-500 font-medium">Perbarui informasi master produk {{ $product->name }} pada etalase Hub Pangandaran.</p>
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 text-red-700 rounded-xl border border-red-200 text-sm font-bold shadow-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <div class="bg-white rounded-[20px] shadow-sm border border-gray-200 p-6 lg:p-10">
        <form id="product-form" action="{{ route('admin.product.update', $product->id_product) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-x-12 gap-y-8">

                <!-- Kiri: Foto -->
                <div class="lg:col-span-5 space-y-4">
                    <div>
                        <label class="block text-sm font-extrabold text-[#013137] mb-3">Foto Produk (Klik untuk mengganti)</label>
                        <div class="mt-1 relative flex flex-col justify-center items-center w-full h-[320px] border-2 border-[#cbd5e1] border-dashed rounded-[16px] bg-[#F8FAFC] hover:bg-gray-100 transition overflow-hidden group">
                            <div id="upload-hint" class="{{ $product->image ? 'hidden' : '' }} space-y-2 text-center flex flex-col items-center pointer-events-none z-0">
                                <span class="font-extrabold text-[#215E68]">Klik untuk memilih file foto</span>
                                <p class="text-xs text-gray-400 font-bold mt-2">Format: JPG, PNG (Maks. 2MB)</p>
                            </div>
                            <img id="image-preview"
                                 src="{{ $product->image ? asset('storage/' . $product->image) : '' }}"
                                 class="{{ $product->image ? '' : 'hidden' }} absolute inset-0 w-full h-full object-cover z-10" />
                            <input id="image" name="image" type="file" accept="image/jpeg, image/png, image/jpg" onchange="previewImage(event)"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                        </div>
                        <p class="text-xs text-gray-400 font-medium mt-2">Biarkan kosong jika tidak ingin mengubah foto produk saat ini.</p>
                    </div>
                </div>

                <!-- Kanan: Input -->
                <div class="lg:col-span-7 space-y-6">

                    <div>
                        <label for="name" class="block text-[13px] font-extrabold text-[#013137] mb-2">Nama Produk</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required
                            class="w-full px-5 py-3.5 bg-[#F8FAFC] border border-gray-200 text-gray-900 text-sm rounded-[10px] focus:bg-white focus:ring-1 focus:ring-[#215E68] focus:border-[#215E68] outline-none font-medium transition">
                    </div>

                    <div>
                        <label for="categories_id_categories" class="block text-[13px] font-extrabold text-[#013137] mb-2">Kategori</label>
                        <select name="categories_id_categories" id="categories_id_categories" required
                            class="w-full px-5 py-3.5 bg-[#F8FAFC] border border-gray-200 text-gray-600 text-sm rounded-[10px] focus:bg-white focus:ring-1 focus:ring-[#215E68] focus:border-[#215E68] outline-none font-medium transition appearance-none bg-no-repeat bg-[right_1rem_center] bg-[length:1em]" style="background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20width%3D%2224%22%20height%3D%2224%22%20fill%3D%22none%22%20stroke%3D%22currentColor%22%20stroke-width%3D%222%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Cpath%20d%3D%22M6%209l6%206%206-6%22%2F%3E%3C%2Fsvg%3E');">
                            <option value="">Pilih Kategori Produk</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id_categories }}" {{ old('categories_id_categories', $product->categories_id_categories) == $category->id_categories ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="price_view" class="block text-[13px] font-extrabold text-[#013137] mb-2">Harga Jual per Kg (Etalase)</label>
                            <input type="text" id="price_view" value="{{ old('price', $product->price) ? number_format((float) old('price', $product->price), 0, ',', '.') : '' }}" required
                                class="w-full px-5 py-3.5 bg-[#F8FAFC] border border-gray-200 text-gray-900 text-sm rounded-[10px] focus:bg-white focus:ring-1 focus:ring-[#215E68] focus:border-[#215E68] outline-none font-medium transition"
                                oninput="formatRupiah(this, 'price')">
                            <input type="hidden" name="price" id="price" value="{{ old('price', (int) $product->price) }}" required>
                        </div>
                        <div>
                            <label for="max_storage_days" class="block text-[13px] font-extrabold text-[#013137] mb-2">Ambang batas segar (Hari)</label>
                            <input type="number" name="max_storage_days" id="max_storage_days" value="{{ old('max_storage_days', $product->max_storage_days) }}" required min="1"
                                class="w-full px-5 py-3.5 bg-[#F8FAFC] border border-gray-200 text-gray-900 text-sm rounded-[10px] focus:bg-white focus:ring-1 focus:ring-[#215E68] focus:border-[#215E68] outline-none font-medium transition">
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-[13px] font-extrabold text-[#013137] mb-2">Deskripsi Produk</label>
                        <textarea name="description" id="description" rows="4" required
                            class="w-full px-5 py-3.5 bg-[#F8FAFC] border border-gray-200 text-gray-900 text-[13px] rounded-[10px] focus:bg-white focus:ring-1 focus:ring-[#215E68] focus:border-[#215E68] outline-none resize-none font-medium transition">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex justify-end space-x-4 pt-4 border-t border-gray-100 mt-6">
                        <a href="{{ route('admin.product.index') }}" class="px-8 py-3.5 bg-white border border-gray-200 text-gray-600 font-extrabold rounded-lg hover:bg-gray-50 transition text-[13px]">
                            Batal
                        </a>
                        <button type="submit" id="submit-btn" class="px-8 py-3.5 bg-[#215E68] hover:bg-[#013137] text-white font-extrabold rounded-lg shadow-md transition text-[13px] flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span id="btn-text">Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function previewImage(event) {
        const input = event.target;
        const preview = document.getElementById('image-preview');
        const hint = document.getElementById('upload-hint');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                hint.classList.add('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function formatRupiah(element, hiddenInputId) {
        let rawValue = element.value.replace(/[^0-9]/g, '');
        document.getElementById(hiddenInputId).value = rawValue;
        element.value = rawValue.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    document.getElementById('product-form')?.addEventListener('submit', function() {
        const btn = document.getElementById('submit-btn');
        const btnText = document.getElementById('btn-text');
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-wait');
        if (btnText) btnText.innerText = 'Menyimpan...';
    });
</script>
@endsection