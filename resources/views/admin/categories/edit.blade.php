<x-layouts::app :title="'Ubah Kategori: '.$category->name">
    @include('admin.partials.header', [
        'title' => 'Ubah kategori',
        'subtitle' => $category->icon.' '.$category->name,
    ])

    @include('admin.categories.partials.form', [
        'action' => route('admin.categories.update', $category),
        'method' => 'PUT',
    ])
</x-layouts::app>
