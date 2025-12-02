<?php

namespace App\Services\Simrs\DTOs;

use Illuminate\Support\Carbon;

class AppointmentDto
{
    public function __construct(
        public string $mrid,
        public int $dsid,
        public Carbon $birthdate,
        public Carbon $tanggal,
        public int $rsid,
        public string $name,
        public string $sex,
        public ?string $hp = null,
        public ?string $alamat = null,
        public int $asuransi = 1,
        public ?string $birthplace = null,
        public int $pid,
        public ?string $txt_asuransi = null,
        public ?string $norujukan = null,
        public ?string $nobpjs = null,
    ) {}

    public function toArray(): array
    {
        return [
            'mrid' => $this->mrid,
            'dsid' => $this->dsid,
            'birthdate' => $this->birthdate->format('Y-m-d'),
            'tanggal' => $this->tanggal->format('Y-m-d'),
            'rsid' => $this->rsid,
            'name' => $this->name,
            'sex' => $this->sex,
            'hp' => $this->hp,
            'alamat' => $this->alamat,
            'asuransi' => $this->asuransi,
            'birthplace' => $this->birthplace,
            'pid' => $this->pid,
            'txt_asuransi' => $this->txt_asuransi,
            'norujukan' => $this->norujukan,
            'nobpjs' => $this->nobpjs,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            mrid: $data['mrid'],
            dsid: (int) $data['dsid'],
            birthdate: Carbon::parse($data['birthdate']),
            tanggal: Carbon::parse($data['tanggal']),
            rsid: (int) $data['rsid'],
            name: $data['name'],
            sex: $data['sex'],
            hp: $data['hp'] ?? null,
            alamat: $data['alamat'] ?? null,
            asuransi: (int) ($data['asuransi'] ?? 1),
            birthplace: $data['birthplace'] ?? null,
            pid: (int) $data['pid'],
            txt_asuransi: $data['txt_asuransi'] ?? null,
            norujukan: $data['norujukan'] ?? null,
            nobpjs: $data['nobpjs'] ?? null,
        );
    }
}
