<div class="cols">
    @foreach (config('microlotes.file_categories') as $category => $label)
        <div class="card"><strong>{{ $label }}</strong>
            <div class="photos" style="margin:8px 0">
                @forelse ($lot->files->where('category', $category) as $file)
                    <figure><a href="{{ route('files.show', $file) }}" target="_blank"><img src="{{ route('files.show', $file) }}" alt="{{ $file->original_name }}"></a>
                        @can('editSheet', $lot) <form method="post" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('¿Eliminar la fotografía?')">@csrf @method('DELETE')<button class="danger small">Quitar</button></form> @endcan
                    </figure>
                @empty
                    <span class="muted">Sin fotografías.</span>
                @endforelse
            </div>
            @can('editSheet', $lot)
                <form method="post" action="{{ route('files.store', $lot) }}" enctype="multipart/form-data" class="inline">@csrf
                    <input type="hidden" name="category" value="{{ $category }}"><input type="file" name="photos[]" accept="image/*" multiple required><button class="alt small">Adjuntar</button>
                </form>
            @endcan
        </div>
    @endforeach
</div>