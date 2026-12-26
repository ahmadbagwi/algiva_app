export type Scale = {
  min: number;
  max: number;
  step: number;
  precision: number;
};
export type AnswerOption = {
  label: string;
  value: string;
  score: number;
  position: number;
};
export type QuestionType =
  "single_choice" | "star_rating" | "numeric" | "textarea";
type Ordered = {
  key: string;
  name: string;
  description: string | null;
  active: boolean;
  position: number;
};
export type Indicator = Ordered & {
  type: QuestionType;
  required: boolean;
  options: AnswerOption[];
  weight: number | null;
  scale: Scale | null;
};
export type Group = Ordered & {
  parent: string | null;
  indicators: Indicator[];
};
export type Rules = {
  method: string;
  raters: string[];
  means: string[];
  components: Record<string, number>;
  scale: Scale | null;
};
export type Instrument = {
  id?: string;
  number: number;
  revision: number;
  status: string;
  name: string;
  description: string | null;
  target: "student" | "staff";
  grade_id: string | null;
  grade_label?: string;
  sections: Group[];
  rules: Rules;
  template?: { active: boolean; code: string };
};
export type Registry = {
  templates: { code: string; active: boolean; versions: Instrument[] }[];
  grades: { id: string; name: string; stage: { name: string } }[];
  defaults: Record<string, Rules>;
  choices: Record<string, string>;
  stars: string[];
};
export const ordered = <T extends { position: number }>(values: T[]) =>
  [...values].sort((a, b) => a.position - b.position);

export function assessmentGroups(version: Instrument) {
  const output: { group: Group; depth: number }[] = [];
  const seen = new Set<Group>();
  function visit(parent: string | null, depth: number) {
    for (const group of ordered(version.sections)) {
      if (!group.active || (group.parent || null) !== parent || seen.has(group))
        continue;
      seen.add(group);
      output.push({ group, depth });
      if (group.key) visit(group.key, depth + 1);
    }
  }
  visit(null, 0);
  return output;
}
