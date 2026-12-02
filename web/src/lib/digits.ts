const BN = "০১২৩৪৫৬৭৮৯";

export const toBnDigits = (s: string): string => s.replace(/\d/g, (d) => BN[Number(d)]);
