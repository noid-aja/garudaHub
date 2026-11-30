@extends('layouts.app')

@section('content')
<div class="card">
    <h1>{{ $project->judul }}</h1>

    <p><b>Klien:</b> {{ $project->client->nama }}</p>
    <p><b>Kategori:</b> {{ $project->kategori }}</p>
    {{-- NIM: 252410102046 | Output encoding Blade {{ }} mencegah Stored XSS pada deskripsi. --}}
    <p class="preserve-lines">{{ $project->deskripsi }}</p>

    <p>
        <b>Budget:</b>
        Rp {{ number_format($project->budget_min, 0, ',', '.') }}
        -
        Rp {{ number_format($project->budget_max, 0, ',', '.') }}
    </p>

    <p>
        <b>Batas lelang:</b>
        {{ $project->batas_lelang->format('d-m-Y') }}
    </p>

    <p><b>Status:</b> {{ $project->completed_at ? 'Selesai' : ucfirst($project->status) }}</p>

    @auth
        @if (
            auth()->user()->role === 'klien'
            && auth()->id() === $project->client_id
            && !$project->bids->contains('is_winner', true)
        )
            <a class="btn"
               href="{{ route('projects.edit', $project, false) }}">
                Edit Proyek
            </a>

            <form method="POST"
                  action="{{ route('projects.destroy', $project, false) }}"
                  class="inline-form">
                @csrf
                @method('DELETE')

                <button class="btn" type="submit">
                    Hapus Proyek
                </button>
            </form>
        @endif
    @endauth
</div>

@if ($errors->any())
    <div class="card error">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

@auth
    @if (
        auth()->user()->role === 'developer'
        && $project->status === 'terbuka'
        && !$project->batas_lelang->isBefore(today())
    )
        <div class="card">
            <h2>Ajukan Penawaran</h2>

            <form method="POST"
                  action="{{ route('bids.store', $project, false) }}">
                @csrf

                <p>
                    Developer:
                    <b>{{ auth()->user()->nama }}</b>
                </p>

                <label>Harga (Rp)</label>
                <input type="number" name="harga" min="1"
                       value="{{ old('harga') }}" required>

                <label>Durasi (hari)</label>
                <input type="number" name="durasi" min="1"
                       value="{{ old('durasi') }}" required>

                <label>Proposal</label>
                <textarea name="proposal"
                          maxlength="5000"
                          required>{{ old('proposal') }}</textarea>

                <button class="btn" type="submit">
                    Kirim Penawaran
                </button>
            </form>
        </div>
    @endif
@endauth

@if ($project->status === 'ditutup' && $project->bids->contains('is_winner', true))
    <div class="card">
        <h2>Rating Developer</h2>
        @if ($project->rating)
            <p><b>{{ str_repeat('★', $project->rating->rating) }}{{ str_repeat('☆', 5 - $project->rating->rating) }} ({{ $project->rating->rating }}/5)</b></p>
            <p class="preserve-lines">{{ $project->rating->review }}</p>
        @elseif (auth()->check() && auth()->user()->role === 'klien' && auth()->id() === $project->client_id)
            @if (!$project->completed_at)
                <form method="POST" action="{{ route('projects.complete', $project, false) }}" data-confirm="Tandai proyek ini selesai?">
                    @csrf
                    <button class="btn" type="submit">Tandai Proyek Selesai</button>
                </form>
            @else
                <form method="POST" action="{{ route('ratings.store', $project, false) }}">
                    @csrf
                    <label for="rating">Rating (1–5 bintang)</label>
                    <select id="rating" name="rating" required>
                        <option value="">Pilih rating</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }} ({{ $i }}/5)</option>
                        @endfor
                    </select>
                    <label for="review">Ulasan (opsional)</label>
                    <textarea id="review" name="review" maxlength="1000">{{ old('review') }}</textarea>
                    <button class="btn" type="submit">Kirim Rating</button>
                </form>
            @endif
        @else
            <p>Belum ada rating untuk proyek ini.</p>
        @endif
    </div>
@endif

<h2>Daftar Penawaran</h2>

@forelse ($project->bids as $bid)
    <div class="card">
        <h3>{{ $bid->developer->nama }}</h3>
        <p>Rating developer: {{ $bid->developer->ratings_count ? number_format($bid->developer->ratings_avg_rating, 1) . '/5 (' . $bid->developer->ratings_count . ' ulasan)' : 'Belum ada rating' }}</p>

        <p>
            <b>Harga:</b>
            Rp {{ number_format($bid->harga, 0, ',', '.') }}
        </p>

        <p><b>Durasi:</b> {{ $bid->durasi }} hari</p>
        <p class="preserve-lines">{{ $bid->proposal }}</p>

        @if ($bid->is_winner)
            <p class="success"><b>Pemenang Lelang</b></p>
        @endif

        @auth
                        @if (
                auth()->user()->role === 'developer'
                && auth()->id() === $bid->developer_id
                && $project->status === 'terbuka'
                && !$project->batas_lelang->isBefore(today())
            )
                <a class="btn"
                   href="{{ route('bids.edit', [$project, $bid], false) }}">
                    Edit Penawaran
                </a>

                <form method="POST"
                      action="{{ route('bids.destroy', [$project, $bid], false) }}"
                      class="inline-form">
                    @csrf
                    @method('DELETE')

                    <button class="btn" type="submit">
                        Hapus Penawaran
                    </button>
                </form>
            @endif

                        @if (
                auth()->user()->role === 'klien'
                && auth()->id() === $project->client_id
                && $project->status === 'terbuka'
                && !$project->bids->contains('is_winner', true)
            )
                <form method="POST"
                      action="{{ route('bids.winner', [$project, $bid], false) }}"
                      data-confirm="Pilih developer ini sebagai pemenang?">
                    @csrf

                    <button class="btn" type="submit">
                        Pilih sebagai Pemenang
                    </button>
                </form>
            @endif
        @endauth
    </div>
@empty
    <div class="card">
        <p>Belum ada penawaran.</p>
    </div>
@endforelse

<a href="{{ route('projects.index', [], false) }}">
    Kembali ke Daftar Proyek
</a>
@endsection
