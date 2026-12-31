<?php
abstract class BaseController
{
    protected PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function isi(array $sumber, string $kunci): string
    {
        return is_string($sumber[$kunci] ?? null) ? trim($sumber[$kunci]) : '';
    }
}
