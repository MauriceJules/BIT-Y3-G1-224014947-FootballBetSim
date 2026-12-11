<?php
final class LeaderboardController extends Controller
{
    public function index(): void
    {
        $this->view('leaderboard', ['title' => 'Leaderboard', 'rows' => Leaderboard::ranking()]);
    }
}
