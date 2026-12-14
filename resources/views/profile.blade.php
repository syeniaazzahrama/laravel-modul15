@extends('layouts.app')

@section('content')
    <div class="container my-4">
        <h1>My Profile</h1>
        <hr>

        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Informasi Pengguna</h5>

                <p class="mb-2">
                    <strong>Nama:</strong> {{ Auth::user()->name }}
                </p>

                <p class="mb-0">
                    <strong>Email:</strong> {{ Auth::user()->email }}
                </p>
            </div>
        </div>
    </div>
@endsection
