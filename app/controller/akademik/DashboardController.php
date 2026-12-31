<?php
class DashboardController extends BaseController
{
    public function index(): array
    {
        return [
            'ringkasan' => (new Dashboard($this->pdo))->ringkasan(),
            'rekap'     => (new Laporan($this->pdo))->rekap([], 8),
        ];
    }
}
