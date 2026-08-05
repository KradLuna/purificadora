<?php

namespace App\Http\Controllers;

use App\Services\LogViewerService;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function __construct(
        private LogViewerService $logViewerService
    ) {}

    public function index()
    {
        $logs = $this->logViewerService->getAvailableLogs();

        return view('logs.index', compact('logs'));
    }

    public function show(string $date)
    {
        $lines = $this->logViewerService->getLogLines($date);

        return view('logs.show', compact(
            'date',
            'lines'
        ));
    }
}
