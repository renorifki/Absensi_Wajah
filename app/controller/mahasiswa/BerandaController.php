<?php
class BerandaController extends BaseController
{
    public function beranda(): void
    {
        $this->render([], '');
    }

    public function profil(): void
    {
        $this->render([], 'profil');
    }
}
