import { useEffect, useState } from "react";
import { apiGet } from "../../../lib/api";
import { CONTENT_EVENT } from "../../../lib/site-behaviors";


// One request per path while the page is open (the home page lists notices twice).
const requests = new Map<string, Promise<unknown>>();
const load = <T>(path: string) => {
  if (!requests.has(path)) {
    const req = apiGet<T>(path);
    req.catch(() => requests.delete(path)); // a failed request is tried again on the next page
    requests.set(path, req);
  }
  return requests.get(path) as Promise<T>;
};

/**
 * Starts with the build-time snapshot (it is what the prerendered HTML shows, so hydration
 * matches), then swaps in the API list. Keeps the snapshot on an error or an empty list.
 */
export function useLiveList<T>(path: string, fallback: T[]): T[] {
  const [items, setItems] = useState(fallback);

  useEffect(() => {
    let alive = true;
    load<{ data: T[] }>(path)
      .then((res) => {
        if (alive && Array.isArray(res.data) && res.data.length > 0)
          setItems(res.data);
      })
      .catch(() => {});
    return () => {
      alive = false;
    };
  }, [path]);

  useEffect(() => {
    if (items !== fallback)
      document.dispatchEvent(new CustomEvent(CONTENT_EVENT));
  }, [items, fallback]);

  return items;
}
