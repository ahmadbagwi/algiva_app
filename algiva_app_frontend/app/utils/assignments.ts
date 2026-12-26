export type Named = { id: string; name: string };
export type InstrumentRef = Named & {
  number: number;
  grade_label: string | null;
  grade_id: string | null;
  target: "staff" | "student";
  template_id: string;
  status?: string;
};
export type WindowRef = {
  id: string;
  name: string;
  year_id: string;
  semester_id: string;
  slot: number | null;
  version_id: string;
  starts_at: string;
  ends_at: string;
  active: boolean;
};
export type PeriodRow = WindowRef & {
  version: InstrumentRef;
  assignments_count: number;
  semester: Named;
  year: Named;
};
export type Directory = {
  years: (Named & { semesters: Named[] })[];
  rooms: (Named & {
    year_id: string;
    grade_id: string;
    grade: Named & { stage: Named };
  })[];
  versions: InstrumentRef[];
  periods: PeriodRow[];
};
export type PersonOption = Named & { code: string; ready: boolean };
export type Participant = PersonOption & {
  managers?: PersonOption[];
  checked?: boolean;
  self?: boolean;
  manager_id?: string;
};
export type CandidateSet = {
  participants: Participant[];
  teachers?: PersonOption[];
};
export type TaskRow = {
  id: string;
  period_id: string;
  classroom_id: string | null;
  employee_id: string | null;
  rater_id: string;
  participant: string;
  assessor: string;
  kind: string;
  status: string;
  starts_at: string;
  ends_at: string;
  created_at: string;
  period: Named & { active: boolean };
  snapshot: {
    period: string;
    template: string;
    year: string;
    semester: string;
    grade: string | null;
    classroom: string | null;
    version: number;
    slot?: number;
  };
  creator?: Named;
  histories?: {
    id: string;
    created_at: string;
    actor: Named;
    action: string;
    reason?: string;
    before?: { assessor: string; starts_at: string; ends_at: string };
    after: { assessor: string; starts_at: string; ends_at: string };
  }[];
};
export const taskKinds: Record<string, string> = {
  teacher: "Guru",
  self: "Self",
  manager: "Manager",
};
export const taskStates: Record<string, string> = {
  scheduled: "Terjadwal",
  assigned: "Ditugaskan",
  in_progress: "Sedang diisi",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};
export function toWib(value: string) {
  return new Date(Date.parse(value) + 7 * 3600000).toISOString().slice(0, 16);
}
export const displayWib = (value: string) => toWib(value).replace("T", " ");
export const versionTitle = (v: InstrumentRef) =>
  v.name + " · v" + v.number + " · " + (v.grade_label || "SDM");
