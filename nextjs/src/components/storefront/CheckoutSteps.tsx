import { Check } from "lucide-react";

/**
 * Compact 3-step checkout progress (Boss 2026-12-14): sits IN the page
 * title's place on cart / checkout / thank-you — never a new section.
 * Done = success check, current = brand number, upcoming = muted.
 * Token colours only, so light/dark + admin brand follow automatically.
 * 22px markers (6px radius) keep all three labels on one line at 320px.
 */
const STEPS = ["Cart", "Checkout", "Thank you"] as const;

export function CheckoutSteps({
  current,
  className = "",
}: {
  current: 1 | 2 | 3;
  className?: string;
}) {
  return (
    <nav aria-label="Checkout progress" className={`mx-auto w-full max-w-md px-4 sm:px-5 ${className}`.trim()}>
      <ol className="flex items-center">
        {STEPS.map((label, i) => {
          const step = i + 1;
          const done = step < current;
          const active = step === current;
          return (
            <li
              key={label}
              aria-current={active ? "step" : undefined}
              className={`flex items-center ${i > 0 ? "min-w-0 flex-1" : ""}`}
            >
              {i > 0 ? (
                <span
                  aria-hidden
                  className={`mx-2 h-[2px] min-w-3 flex-1 rounded-full sm:mx-3 ${
                    done || active ? "bg-success" : "bg-border"
                  }`}
                />
              ) : null}
              <span className="flex shrink-0 items-center gap-1.5">
                <span
                  aria-hidden
                  className={`grid h-[1.375rem] w-[1.375rem] shrink-0 place-items-center rounded-md text-xs font-bold tabular-nums sm:h-6 sm:w-6 ${
                    done
                      ? "bg-success text-success-foreground"
                      : active
                        ? "bg-brand text-brand-foreground"
                        : "border border-border bg-surface text-muted-foreground"
                  }`}
                >
                  {done ? <Check size={13} strokeWidth={3} /> : step}
                </span>
                <span
                  className={`whitespace-nowrap text-[13px] leading-none sm:text-sm ${
                    active
                      ? "font-semibold text-foreground"
                      : done
                        ? "font-medium text-foreground"
                        : "text-muted-foreground"
                  }`}
                >
                  {label}
                  {done ? <span className="sr-only"> (completed)</span> : null}
                </span>
              </span>
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
