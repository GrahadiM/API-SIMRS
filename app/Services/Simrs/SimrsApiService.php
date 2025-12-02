<?php

namespace App\Services\Simrs;

interface SimrsApiService
{
    public function authenticate(): string;

    // Hospital related
    public function getHospitals(array $params = []): array;

    // Doctor endpoints dari Postman
    public function getDoctorsByHospital(int $hospitalId, int $page = 1, bool $group = true): array;
    public function getDoctorsByPolyclinic(int $polyclinicId): array;
    public function getDoctorsBySpecialist(string $specialistId): array;

    // Master data
    public function getPolyclinics(): array;
    public function getSpecialists(): array;

    // Untuk sync jobs yang membutuhkan semua data
    public function getAllDoctorsByHospital(int $hospitalId): array;

    // Method lainnya sesuai kebutuhan Postman
    public function getSchedulesByDoctor(int $doctorId): array;
    public function getScheduleDetail(int $scheduleId, array $params): array;
    public function getQuotaSchedule(int $scheduleId, string $date, array $params): array;
    public function validateMedicalRecord(string $mrNumber, string $birthDate): array;
    public function createAppointment($appointmentDto): array;
    public function cancelAppointment(string $bookingCode, array $params): array;
    public function getAppointmentsByPatient(string $mrNumber, string $birthDate): array;
}
