<x-layouts::app title="Tambah Kategori">
    @include('admin.partials.header', ['title' => 'Tambah kategori'])

    @include('admin.categories.partials.form', [
        'action' => route('admin.categories.store'),
        'method' => 'POST',
    ])
</x-layouts::app>
