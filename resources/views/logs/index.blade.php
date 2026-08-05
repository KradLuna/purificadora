@extends('adminlte::page')

@section('title', 'Logs del Sistema')

@section('content_header')
    <h1>Logs del Sistema</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            <table id="logs-table" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Archivo</th>
                        <th>Tamaño</th>
                        <th>Última modificación</th>
                        <th width="120">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log['date'] }}</td>
                            <td>{{ $log['filename'] }}</td>
                            <td>{{ $log['size'] }}</td>
                            <td>{{ $log['modified_at'] }}</td>
                            <td>
                                <a href="{{ route('logs.show', $log['date']) }}" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i>
                                    Ver
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap4.min.css">
@stop

@section('js')
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap4.min.js"></script>

    <!-- SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $('#logs-table').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            },
            responsive: true,
            autoWidth: false,
            order: [
                [0, 'desc']
            ]
        });
    </script>
@stop
