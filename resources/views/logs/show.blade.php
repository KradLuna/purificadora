@extends('adminlte::page')

@section('title', 'Log ' . $date)

@section('content_header')
    <h1>Log {{ $date }}</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <a href="{{ route('logs.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>
                Regresar
            </a>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-striped">

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Nivel</th>
                        <th>Canal</th>
                        <th>Mensaje</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($lines as $entry)
                        <tr>

                            <td>{{ $entry['datetime'] }}</td>

                            <td>{{ $entry['level'] }}</td>

                            <td>{{ $entry['channel'] }}</td>

                            <td>{{ $entry['message'] }}</td>

                        </tr>
                    @endforeach

                </tbody>

            </table>

        </div>

    </div>

@stop
