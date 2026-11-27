import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { api, Row, User } from "./api";
export type Workspace = {
  user: User;
  branch: string;
  branches: Row[];
  setBranch: (b: string) => void;
  can: (permission: string) => boolean;
  toast: (message: string, error?: boolean) => void;
  refresh: () => void;
  version: number;
  navigate: (p: string) => void;
};
export const WorkspaceContext = createContext<Workspace>(null!);
export const useWorkspace = () => useContext(WorkspaceContext);
export function useResource<T = any>(
  path: string | null,
  load: (path: string) => Promise<T> = api,
) {
  const { version } = useWorkspace();
  const request = useMemo(() => ({ path, load }), [path, load, version]);
  const [result, setResult] = useState<{
    request: typeof request;
    data: T | null;
    error: string;
  } | null>(null);
  useEffect(() => {
    if (!request.path) return;
    let live = true;
    request
      .load(request.path)
      .then((data) => {
        if (live) setResult({ request, data, error: "" });
      })
      .catch((error: Error) => {
        if (live) setResult({ request, data: null, error: error.message });
      });
    return () => {
      live = false;
    };
  }, [request]);
  const current = result?.request === request ? result : null;
  return {
    data: current?.data ?? null,
    error: current?.error ?? "",
    loading: !!path && current === null,
  };
}
