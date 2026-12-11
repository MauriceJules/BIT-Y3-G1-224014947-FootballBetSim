<?php
final class HomeController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $q = $this->query('q');
        $status = $this->query('status');
        $matches = FootballMatch::search($q, $status, (int) ($user['user_id'] ?? 0));
        $this->view('home', compact('matches', 'q', 'status') + ['title' => 'Matches']);
    }
}
