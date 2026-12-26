export const absComponents = [
  "1_self",
  "1_manager",
  "2_self",
  "2_manager",
] as const;

export type AbsCalculation = {
  rule_version: string;
  calculated_at: string;
  scores: Record<string, string>;
};

export type AnnualScores = {
  calculation: AbsCalculation | null;
  full_access: boolean;
  columns: Record<string, { status: string }>;
  rows: {
    id: string;
    values: Record<string, { value: number | string } | null>;
  }[];
};

export function scoreLabel(annual: AnnualScores, id: string) {
  const score = annual.calculation?.scores[id];
  if (score !== undefined) return score.replace(".", ",");
  if (!annual.full_access && absComponents.some((key) => !annual.columns[key]))
    return "—";
  return "Penilaian Belum Lengkap";
}
