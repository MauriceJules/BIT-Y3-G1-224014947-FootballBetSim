<?php
final class ErrorController extends Controller
{
    public function notFound(): void         { $this->view('errors/error', ['title' => 'Not found', 'code' => 404, 'msg' => 'That page does not exist.'], 404); }
    public function forbidden(): void        { $this->view('errors/error', ['title' => 'Forbidden', 'code' => 403, 'msg' => 'You do not have permission to view this page.'], 403); }
    public function methodNotAllowed(): void { $this->view('errors/error', ['title' => 'Not allowed', 'code' => 405, 'msg' => 'That action is not allowed here.'], 405); }
    public function csrf(): void             { $this->view('errors/error', ['title' => 'Session expired', 'code' => 419, 'msg' => 'Your form expired or the security token was invalid. Go back, refresh the page and try again.'], 419); }
    public function serverError(): void      { $this->view('errors/error', ['title' => 'Server error', 'code' => 500, 'msg' => 'Something went wrong on our side.'], 500); }
}
