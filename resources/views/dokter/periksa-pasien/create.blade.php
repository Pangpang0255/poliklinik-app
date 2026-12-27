<x-layouts.app title="Periksa Pasien">

	<div class="flex items-center gap-3 mb-6">
		<a href="{{ route('periksa-pasien.index') }}" class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
			<i class="fas fa-arrow-left text-xs"></i>
		</a>
		<h2 class="text-2xl font-bold text-slate-800">Periksa Pasien</h2>
	</div>

	<div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
		<div class="card-body p-7">

			<form action="{{ route('periksa-pasien.store') }}" method="POST" id="formPeriksaPasien">
				@csrf

				<input type="hidden" name="id_daftar_poli" value="{{ $id }}">
				<input type="hidden" name="obat_json" id="obatJson" value="{{ old('obat_json', '[]') }}">
				<input type="hidden" name="biaya_periksa" id="biayaPeriksa" value="{{ old('biaya_periksa', 0) }}">

				<div class="grid grid-cols-1 gap-5">

					<div>
						<label class="block text-sm font-semibold text-slate-700 mb-1">
							Pilih Obat <span class="text-red-500">*</span>
						</label>
						<div class="flex gap-2">
							<select id="obatSelect" class="select select-bordered w-full rounded-lg text-sm @error('obat_json') select-error @enderror">
								<option value="">-- Pilih Obat --</option>
								@foreach($obats as $obat)
								<option value="{{ $obat->id }}" data-nama="{{ $obat->nama_obat }}" data-kemasan="{{ $obat->kemasan ?? '-' }}" data-harga="{{ $obat->harga }}" data-stok="{{ $obat->stok }}" @disabled($obat->stok <= 0)>
									{{ $obat->nama_obat }} ({{ $obat->kemasan ?? '-' }}) - Rp {{ number_format($obat->harga, 0, ',', '.') }} · Stok: {{ $obat->stok }} {{ $obat->kemasan ?? 'satuan' }}{{ $obat->stok <= 0 ? ' (Habis)' : '' }}
								</option>
								@endforeach
							</select>
							<button type="button" id="btnTambahObat" class="btn bg-[#2d4499] hover:bg-[#1e2d6b] text-white border-none rounded-lg px-4">
								Tambah
							</button>
						</div>
						@if ($obats->isNotEmpty() && $obats->every(fn ($obat) => $obat->stok <= 0))
						<p class="text-xs text-red-600 mt-1">Semua obat sedang habis. Hubungi admin untuk menambah stok.</p>
						@endif
						@error('obat_json')
						<p class="text-xs text-red-500 mt-1">{{ $message }}</p>
						@enderror
					</div>

					<div>
						<label class="block text-sm font-semibold text-slate-700 mb-2">Obat Terpilih</label>
						<div id="obatKosong" class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-500">
							Belum ada obat yang dipilih.
						</div>
						<div id="stokWarning" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800" role="alert" aria-live="polite"></div>
						<div id="daftarObatTerpilih" class="space-y-2"></div>
					</div>

					<div>
						<label class="block text-sm font-semibold text-slate-700 mb-1">Total Harga</label>
						<div class="flex items-center border-2 border-slate-200 rounded-lg px-4 py-2.5 bg-slate-50">
							<span class="text-slate-600 text-sm font-semibold mr-2">Rp</span>
							<input type="text" id="totalHargaTampil" class="w-full text-sm text-slate-700 bg-transparent focus:outline-none" value="0" readonly>
						</div>
						@error('biaya_periksa')
						<p class="text-xs text-red-500 mt-1">{{ $message }}</p>
						@enderror
					</div>

					<div>
						<label class="block text-sm font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
						<textarea name="catatan" rows="4" placeholder="Masukkan catatan..." class="textarea textarea-bordered w-full rounded-lg text-sm resize-none @error('catatan') textarea-error @enderror">{{ old('catatan') }}</textarea>
						@error('catatan')
						<p class="text-xs text-red-500 mt-1">{{ $message }}</p>
						@enderror
					</div>

				</div>

				<div class="flex gap-3 mt-6">
					<button type="submit" class="btn bg-[#2d4499] hover:bg-[#1e2d6b] text-white border-none rounded-lg px-6">
						<i class="fas fa-save"></i>
						Simpan
					</button>
					<a href="{{ route('periksa-pasien.index') }}" class="btn bg-slate-100 hover:bg-slate-200 text-slate-600 border-none rounded-lg px-6">
						Batal
					</a>
				</div>

			</form>
		</div>
	</div>

	<script>
		(() => {
			const obatSelect = document.getElementById('obatSelect');
			const btnTambahObat = document.getElementById('btnTambahObat');
			const daftarObatTerpilih = document.getElementById('daftarObatTerpilih');
			const obatKosong = document.getElementById('obatKosong');
			const obatJson = document.getElementById('obatJson');
			const biayaPeriksa = document.getElementById('biayaPeriksa');
			const totalHargaTampil = document.getElementById('totalHargaTampil');
			const stokWarning = document.getElementById('stokWarning');
			const stockEndpoint = @json(route('periksa-pasien.stock'));

			const selectedObat = new Map();

			const formatRupiah = (angka) => new Intl.NumberFormat('id-ID').format(angka || 0);
			const satuanObat = (item) => item.kemasan && item.kemasan !== '-' ? item.kemasan : 'satuan';

			const updateState = () => {
				const items = Array.from(selectedObat, ([id, item]) => ({ id: Number(id), jumlah: item.jumlah }));
				const total = Array.from(selectedObat.values()).reduce((sum, item) => sum + Number(item.harga) * item.jumlah, 0);

				obatJson.value = JSON.stringify(items);
				biayaPeriksa.value = total;
				totalHargaTampil.value = formatRupiah(total);

				obatKosong.style.display = items.length ? 'none' : 'block';
			};

			const renderDaftar = () => {
				daftarObatTerpilih.innerHTML = '';

				selectedObat.forEach((item, id) => {
					const row = document.createElement('div');
					row.className = 'flex items-center justify-between border border-slate-200 rounded-lg px-3 py-2 bg-white';
					row.innerHTML = `
						<div>
							<p class="text-sm font-semibold text-slate-700">${item.nama}</p>
							<p class="text-xs text-slate-500">${item.kemasan} - Rp ${formatRupiah(item.harga)} / satuan</p>
							<p class="text-xs ${item.stok <= 10 ? 'text-amber-700' : 'text-emerald-700'}">Stok tersedia: ${item.stok} ${satuanObat(item)}${item.stok <= 10 ? ' · Stok menipis' : ''}</p>
						</div>
						<div class="flex items-center gap-2">
							<div class="join">
								<button type="button" class="btn btn-sm join-item" data-action="decrease" data-id="${id}" aria-label="Kurangi jumlah">−</button>
								<span class="join-item flex items-center px-3 border border-slate-200 text-sm font-semibold">${item.jumlah}</span>
								<button type="button" class="btn btn-sm join-item" data-action="increase" data-id="${id}" aria-label="Tambah jumlah">+</button>
							</div>
							<button type="button" class="btn btn-xs bg-red-100 hover:bg-red-200 text-red-600 border-none" data-action="remove" data-id="${id}">
							Hapus
						</button>
						</div>
					`;
					daftarObatTerpilih.appendChild(row);
				});

				updateState();
			};

			const refreshStok = async () => {
				try {
					const response = await fetch(stockEndpoint, {
						headers: { 'Accept': 'application/json' },
						cache: 'no-store',
					});
					if (!response.ok) {
						return;
					}

					const stokTerkini = new Map((await response.json()).map((obat) => [Number(obat.id), Number(obat.stok)]));
					let pesanPerubahan = '';

					Array.from(obatSelect.options).forEach((option) => {
						if (!option.value || !stokTerkini.has(Number(option.value))) {
							return;
						}

						const stok = stokTerkini.get(Number(option.value));
						const satuan = option.dataset.kemasan && option.dataset.kemasan !== '-' ? option.dataset.kemasan : 'satuan';
						option.dataset.stok = String(stok);
						option.disabled = stok <= 0;
						option.textContent = `${option.dataset.nama} (${option.dataset.kemasan}) - Rp ${formatRupiah(option.dataset.harga)} · Stok: ${stok} ${satuan}${stok <= 0 ? ' (Habis)' : ''}`;
					});

					selectedObat.forEach((item, id) => {
						const stok = stokTerkini.get(Number(id));
						if (stok === undefined) {
							return;
						}

						item.stok = stok;
						if (stok <= 0) {
							selectedObat.delete(id);
							pesanPerubahan = `Stok ${item.nama} habis dan obat tersebut dihapus dari pilihan.`;
						} else if (item.jumlah > stok) {
							item.jumlah = stok;
							pesanPerubahan = `Stok ${item.nama} berubah. Jumlah pilihan disesuaikan menjadi ${stok} ${satuanObat(item)}.`;
						}
					});

					if (pesanPerubahan) {
						stokWarning.textContent = pesanPerubahan;
						stokWarning.classList.remove('hidden');
					}
					renderDaftar();
				} catch (error) {
					// The server still validates the latest stock when the prescription is saved.
				}
			};

			const tambahObat = () => {
				const option = obatSelect.options[obatSelect.selectedIndex];
				const id = option.value;

				if (!id) {
					return;
				}

				if (!selectedObat.has(id)) {
					const stok = Number(option.dataset.stok);
					if (stok < 1) {
						stokWarning.textContent = `Stok ${option.dataset.nama} sedang habis.`;
						stokWarning.classList.remove('hidden');
						obatSelect.value = '';
						return;
					}

					selectedObat.set(id, {
						nama: option.dataset.nama,
						kemasan: option.dataset.kemasan,
						harga: Number(option.dataset.harga),
						stok,
						jumlah: 1,
					});
					stokWarning.classList.add('hidden');
					stokWarning.textContent = '';
					renderDaftar();
				}

				obatSelect.value = '';
			};

			btnTambahObat.addEventListener('click', tambahObat);
			obatSelect.addEventListener('change', () => {
				if (obatSelect.value) {
					tambahObat();
				}
			});

			daftarObatTerpilih.addEventListener('click', (event) => {
				const button = event.target.closest('button[data-action][data-id]');
				if (!button) {
					return;
				}

				const item = selectedObat.get(button.dataset.id);
				if (button.dataset.action === 'remove') {
					selectedObat.delete(button.dataset.id);
				} else if (item && button.dataset.action === 'increase') {
					if (item.jumlah >= item.stok) {
						stokWarning.textContent = `Stok ${item.nama} hanya tersedia ${item.stok} ${satuanObat(item)}.`;
						stokWarning.classList.remove('hidden');
						return;
					}
					item.jumlah += 1;
				} else if (item && button.dataset.action === 'decrease') {
					item.jumlah = Math.max(1, item.jumlah - 1);
				}
				stokWarning.classList.add('hidden');
				stokWarning.textContent = '';
				renderDaftar();
			});

			try {
				const oldItems = JSON.parse(obatJson.value || '[]');
				if (Array.isArray(oldItems)) {
					oldItems.forEach((oldItem) => {
						const id = typeof oldItem === 'object' && oldItem !== null ? oldItem.id : oldItem;
						const option = obatSelect.querySelector(`option[value="${id}"]`);
						if (option && Number(option.dataset.stok) > 0) {
							selectedObat.set(String(id), {
								nama: option.dataset.nama,
								kemasan: option.dataset.kemasan,
								harga: Number(option.dataset.harga),
								stok: Number(option.dataset.stok),
								jumlah: Math.max(1, Math.min(Number(oldItem?.jumlah) || 1, Number(option.dataset.stok))),
							});
						}
					});
				}
			} catch (error) {
				obatJson.value = '[]';
			}

			renderDaftar();
			refreshStok();
			window.setInterval(refreshStok, 15000);
		})();
	</script>

</x-layouts.app>
