@props(['offer', 'action', 'capacity'])
<form method="POST" action="{{ $action }}" class="space-y-2 rounded-xl border border-emerald-100 p-3">
    @csrf @method('PATCH')
    <input type="hidden" name="revision" value="{{ $offer->revision }}">
    <button name="status_penawaran" value="diterima" class="rounded-lg bg-emerald-700 px-3 py-2 text-white">Terima</button>
    <button name="status_penawaran" value="ditolak" class="rounded-lg border px-3 py-2 text-red-700">Tolak</button>
</form>
<details class="rounded-xl border p-3"><summary>Tawaran balik</summary>
<form method="POST" action="{{ $action }}" class="grid gap-2">
    @csrf @method('PATCH')
    <input type="hidden" name="revision" value="{{ $offer->revision }}">
    <input type="hidden" name="status_penawaran" value="negosiasi">
    <label>Nominal (Rp)<input class="block rounded-xl border p-2" required type="number" min="1000000" max="{{ $capacity['amount'] }}" name="jumlah_penawaran" value="{{ (int)$offer->jumlah_penawaran }}"></label>
    <label>Ekuitas (%)<input class="block rounded-xl border p-2" required type="number" min="1" max="{{ floor($capacity['equity']) }}" name="persentase_ekuitas" value="{{ (int)$offer->skema_investasi }}"></label>
    <label class="block text-sm">Return yang diharapkan (%) &mdash; bukan keuntungan yang dijamin<input class="block rounded-xl border p-2" name="expected_return" type="number" min="0" max="999999.99" step=".01" value="{{ $offer->expected_return }}"></label>
    <button class="rounded-lg bg-emerald-700 px-3 py-2 text-white">Kirim tawaran balik</button>
</form></details>
