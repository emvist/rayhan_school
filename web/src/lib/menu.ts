import type { Page } from "../pages/site/pages";

// Top-level menu items (0-based, in old-nav order) marked active on each page, as on the old site:
// 0 Home, 1 About, 2 Administration, 3 Academics, 4 Admission, 5 Co-curricular, 6 Gallery, 7 Notice, 8 Contact, 9 Log in.
const MENU_ACTIVE: Record<Page, number[]> = {
  index: [0], messages: [0, 1], about: [1], administration: [2], teachers: [2, 3],
  academics: [3], curriculum: [3], rules: [3], admission: [4], activities: [5],
  library: [5], auditorium: [5], gallery: [6], notice: [7], vacancy: [7], contact: [8], login: [],
};

export const menuClass = (page: Page, item: number) =>
  MENU_ACTIVE[page].includes(item) ? "is-active" : undefined;
