"use client";
import { Check } from "lucide-react";
import { isMultiColour, swatchColour } from "@/features/catalog/colour-swatch";

/** Colour variant as an image + name chip (Boss 2026-12-11: dot swatches
 *  read backdated and mismatch the actual product). The variant's own
 *  photo leads, the name stays readable, selection is unmistakable
 *  (brand border + ring + check). No photo = name chip with a colour
 *  block (hex / multi gradient / initial). Compact 44px touch height;
 *  long colour names wrap inside the chip (never truncate — the name
 *  is the information), so chip height is dynamic. */
export function ColourChip({
  colour,
  image,
  selected,
  disabled,
  onClick,
  label,
}: {
  colour: string;
  image?: string | null;
  selected: boolean;
  disabled?: boolean;
  onClick: () => void;
  label?: string;
}) {
  return (
    <button
      type="button"
      disabled={disabled}
      aria-pressed={selected}
      aria-label={label ?? (disabled ? `Colour ${colour}, out of stock` : `Colour ${colour}`)}
      title={colour}
      onClick={onClick}
      className={`flex min-h-11 min-w-0 max-w-full items-stretch gap-2 overflow-hidden rounded-[4px] border bg-background pr-2.5 text-sm font-medium transition-colors duration-(--motion-fast) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${
        selected ? "border-brand ring-1 ring-brand" : "border-border hover:border-border-strong"
      } ${disabled ? "cursor-not-allowed opacity-50" : ""}`}
    >
      <ColourChipFace colour={colour} image={image} />
      <span
        className={`flex min-w-0 items-center py-1.5 leading-snug [overflow-wrap:anywhere] ${disabled ? "line-through" : ""} ${selected ? "font-semibold" : ""}`}
      >
        {colour}
      </span>
      {selected && (
        <span
          aria-hidden
          className="grid h-4 w-4 shrink-0 place-items-center self-center rounded-full bg-brand text-brand-foreground"
        >
          <Check size={11} strokeWidth={3} />
        </span>
      )}
    </button>
  );
}

/** The visual left block of a colour chip — also used by the shop
 *  filter's checkbox chips, where a <button> cannot be used. */
export function ColourChipFace({ colour, image }: { colour: string; image?: string | null }) {
  const hex = swatchColour(colour);
  if (image) {
    return (
      <img
        src={image}
        alt=""
        loading="lazy"
        decoding="async"
        className="h-full w-8 shrink-0 border-r border-border object-cover"
      />
    );
  }
  return (
    <span
      aria-hidden
      className="grid h-full w-8 shrink-0 place-items-center border-r border-border bg-surface text-xs font-bold text-muted-foreground"
      style={
        isMultiColour(colour)
          ? { background: "conic-gradient(#dc2626,#facc15,#1e7d46,#2563eb,#7c3aed,#dc2626)" }
          : hex
            ? { background: hex }
            : undefined
      }
    >
      {!hex && !isMultiColour(colour) ? colour.slice(0, 1).toUpperCase() : null}
    </span>
  );
}
