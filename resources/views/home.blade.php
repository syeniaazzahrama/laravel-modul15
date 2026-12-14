@extends('layouts.app')

@section('content')
    @include('default')

    <div class="container mt-4 mb-5">
        <div class="border rounded-3 p-3 bg-white">
            <h5>Jumlah Karyawan per Posisi</h5>
            <canvas id="employeeChart"></canvas>
        </div>

        <div class="border rounded-3 p-3 bg-white mt-4">
            <h5>Jumlah Karyawan per Kelompok Umur</h5>
            <div style="max-width: 450px; height: 300px; margin: auto;">
                <canvas id="ageChart"></canvas>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        fetch('/chart-data')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Gagal mengambil data grafik');
                }
                return response.json();
            })
            .then(data => {

                new Chart(document.getElementById('employeeChart'), {
                    type: 'bar',
                    data: {
                        labels: data.positionLabels,
                        datasets: [{
                            label: 'Jumlah Karyawan',
                            data: data.positionCounts,
                        }],
                    },
                });

                new Chart(document.getElementById('ageChart'), {
                    type: 'doughnut',
                    data: {
                        labels: data.ageLabels,
                        datasets: [{
                            label: 'Jumlah Karyawan',
                            data: data.ageCounts,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 20,
                                    padding: 10,
                                    font: {
                                        size: 12
                                    }
                                }
                            }
                        }
                    },
                });

            })
            .catch(error => {
                console.error('Gagal mengambil data grafik:', error);
            });
    </script>
@endpush
