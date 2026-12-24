export const resources: Record<string, { title: string; fields: string[] }> = {
  schools: { title: "Identitas sekolah", fields: ["name", "address", "phone"] },
  "academic-years": {
    title: "Tahun ajaran",
    fields: ["name", "starts_on", "ends_on"],
  },
  semesters: {
    title: "Semester",
    fields: ["year_id", "name", "starts_on", "ends_on"],
  },
  stages: { title: "Jenjang", fields: ["name"] },
  grades: { title: "Tingkat", fields: ["stage_id", "name"] },
  classrooms: { title: "Kelas", fields: ["year_id", "grade_id", "name"] },
  people: { title: "Individu", fields: ["code", "name", "user_id"] },
  students: { title: "Siswa", fields: ["person_id", "code"] },
  guardians: { title: "Orang tua / wali", fields: ["person_id"] },
  guardianships: {
    title: "Relasi wali",
    fields: ["student_id", "guardian_id", "relationship"],
  },
  employees: { title: "SDM", fields: ["person_id", "code", "is_teacher"] },
  teachings: {
    title: "Penugasan guru",
    fields: ["teacher_id", "classroom_id"],
  },
  placements: {
    title: "Riwayat kelas",
    fields: ["student_id", "classroom_id", "starts_on", "ends_on"],
  },
  supervisions: {
    title: "Penugasan manager",
    fields: ["employee_id", "manager_id", "starts_on", "ends_on"],
  },
};

export const references: Record<string, string> = {
  user_id: "users",
  year_id: "academic-years",
  stage_id: "stages",
  grade_id: "grades",
  person_id: "people",
  student_id: "students",
  guardian_id: "guardians",
  classroom_id: "classrooms",
  teacher_id: "employees",
  employee_id: "employees",
  manager_id: "employees",
};

export const titles: Record<string, string> = {
  name: "Nama",
  address: "Alamat",
  phone: "Telepon",
  code: "Kode unik",
  starts_on: "Mulai",
  ends_on: "Selesai",
  user_id: "Akun login",
  year_id: "Tahun ajaran",
  stage_id: "Jenjang",
  grade_id: "Tingkat",
  person_id: "Individu",
  student_id: "Siswa",
  guardian_id: "Wali",
  classroom_id: "Kelas",
  teacher_id: "Guru",
  employee_id: "SDM",
  manager_id: "Manager",
  is_teacher: "Berstatus guru",
  relationship: "Hubungan",
};

export interface MasterRow {
  id: string;
  label: string;
  labels: Record<string, string>;
  [key: string]: any;
}
export interface MasterPage {
  data: MasterRow[];
  current_page: number;
  last_page: number;
  total: number;
}
