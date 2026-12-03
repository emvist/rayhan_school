import {
  FALLBACK,
  type Lang,
  type Teacher,
  pick,
  rowNumber,
} from "../../../lib/live-content";
import { useLiveList } from "./useLiveList";

export default function TeacherRows({ lang }: { lang: Lang }) {
  const teachers = useLiveList<Teacher>("/teachers", FALLBACK.teachers);
  return (
    <>
      {teachers.map((t, i) => (
        <tr key={`${t.name_en}-${i}`} data-group={t.group ?? "other"}>
          <td>{rowNumber(lang, i + 1)}</td>
          <td>
            <b>{pick(lang, t.name_bn, t.name_en)}</b>
          </td>
          <td>{pick(lang, t.designation_bn, t.designation_en)}</td>
          <td>{pick(lang, t.department_bn, t.department_en)}</td>
          <td>{t.qualification ?? ""}</td>
          <td>{t.training ?? ""}</td>
        </tr>
      ))}
    </>
  );
}
