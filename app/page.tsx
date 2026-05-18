"use client";

import { useMemo, useState } from "react";

type CategoryFilter =
  | "All"
  | "Attractions"
  | "Cabins"
  | "Dining"
  | "Services"
  | "Weddings"
  | "Religious"
  | "Outdoor";

type Business = {
  name: string;
  categories: CategoryFilter[];
  categoryLabel: string;
  location: string;
  description: string;
  website: string;
};

const filters: CategoryFilter[] = [
  "All",
  "Attractions",
  "Cabins",
  "Dining",
  "Services",
  "Weddings",
  "Religious",
  "Outdoor",
];

const businesses: Business[] = [
  {
    name: "Tennessee Bible Museum",
    categories: ["Religious", "Attractions"],
    categoryLabel: "Religious / Attractions",
    location: "Pigeon Forge, TN",
    website: "https://tnbiblemuseum.com/",
    description:
      "A unique museum experience featuring biblical history and exhibits in the Smoky Mountains area.",
  },
  {
    name: "Pigeon Forge Snow",
    categories: ["Attractions"],
    categoryLabel: "Attractions",
    location: "Pigeon Forge, TN",
    website: "https://pigeonforgesnow.com/",
    description: "Indoor snow tubing and family-friendly winter fun in Pigeon Forge.",
  },
  {
    name: "Preachers Smokehouse",
    categories: ["Dining"],
    categoryLabel: "Dining",
    location: "Sevierville, TN",
    website: "https://preacherssmokehouse.com/",
    description: "Local smokehouse dining with hearty barbecue flavor near the Smokies.",
  },
  {
    name: "Rocky Top Mountain Coaster",
    categories: ["Attractions", "Outdoor"],
    categoryLabel: "Attractions / Outdoor",
    location: "Pigeon Forge, TN",
    website: "https://www.rockytopcoaster.com/",
    description: "A mountain coaster attraction offering scenic Smoky Mountain thrills.",
  },
  {
    name: "Sevier Lash Envy",
    categories: ["Services"],
    categoryLabel: "Services",
    location: "Sevierville, TN",
    website: "https://linktr.ee/SevierLashEnvyLLC",
    description: "Local beauty and lash services serving the Sevier County area.",
  },
  {
    name: "Appalachian Septic and Pumping – ASAP",
    categories: ["Services"],
    categoryLabel: "Services",
    location: "Sevierville, TN",
    website: "https://www.appalachianseptic.com/",
    description: "Septic pumping and service support for local homes and businesses.",
  },
  {
    name: "Bear Mountain Weddings",
    categories: ["Weddings"],
    categoryLabel: "Weddings",
    location: "Sevierville, TN",
    website: "https://bearmountainweddings.com",
    description: "Smoky Mountain wedding venue and event services.",
  },
  {
    name: "Right Angle Technology",
    categories: ["Services"],
    categoryLabel: "Services",
    location: "Sevierville, TN",
    website: "https://rightangletechnology.com",
    description: "Local technology support and business tech services.",
  },
];

export default function Home() {
  const [activeFilter, setActiveFilter] = useState<CategoryFilter>("All");

  const visibleBusinesses = useMemo(() => {
    if (activeFilter === "All") {
      return businesses;
    }

    return businesses.filter((business) =>
      business.categories.includes(activeFilter),
    );
  }, [activeFilter]);

  return (
    <main className="min-h-screen bg-slate-950 px-4 py-6 text-white sm:px-6 lg:px-8">
      <section className="mx-auto max-w-6xl rounded-[2rem] border border-white/10 bg-white/[0.04] p-4 shadow-2xl shadow-sky-950/40 backdrop-blur sm:p-6 lg:p-8">
        <div className="mb-6 flex flex-col gap-3 border-b border-white/10 pb-5">
          <p className="text-xs font-bold uppercase tracking-[0.28em] text-sky-300">
            SmokyVerse Widget Preview
          </p>
          <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
              <h1 className="text-3xl font-black tracking-tight text-white sm:text-4xl">
                Everything Smokies Listings
              </h1>
              <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">
                Featured SmokyFans business directory listings in a clean embeddable layout.
              </p>
            </div>
            <div className="rounded-full border border-amber-300/40 bg-amber-300/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-amber-200">
              WordPress canvas ready
            </div>
          </div>
        </div>

        <div className="mb-6 flex flex-wrap gap-2">
          {filters.map((filter) => {
            const isActive = filter === activeFilter;

            return (
              <button
                key={filter}
                type="button"
                onClick={() => setActiveFilter(filter)}
                className={`rounded-full border px-4 py-2 text-sm font-semibold transition ${
                  isActive
                    ? "border-sky-300 bg-sky-400 text-slate-950 shadow-lg shadow-sky-500/20"
                    : "border-white/15 bg-white/5 text-slate-200 hover:border-sky-300/60 hover:bg-sky-300/10"
                }`}
              >
                {filter}
              </button>
            );
          })}
        </div>

        {visibleBusinesses.length > 0 ? (
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {visibleBusinesses.map((business) => (
              <article
                key={business.name}
                className="group flex min-h-64 flex-col rounded-3xl border border-white/10 bg-slate-900/75 p-5 shadow-xl shadow-black/20 transition hover:-translate-y-1 hover:border-sky-300/50 hover:bg-slate-900"
              >
                <div className="mb-4 flex items-start justify-between gap-3">
                  <div>
                    <p className="text-xs font-bold uppercase tracking-[0.22em] text-amber-200">
                      {business.categoryLabel}
                    </p>
                    <h2 className="mt-2 text-xl font-black leading-tight text-white">
                      {business.name}
                    </h2>
                  </div>
                  <span className="rounded-full border border-sky-300/30 bg-sky-300/10 px-3 py-1 text-xs font-bold text-sky-200">
                    Live
                  </span>
                </div>

                <p className="mb-4 text-sm font-semibold text-slate-300">
                  {business.location}
                </p>

                <p className="flex-1 text-sm leading-6 text-slate-300">
                  {business.description}
                </p>

                <a
                  href={business.website}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-5 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-sky-300 to-cyan-400 px-5 py-3 text-sm font-black text-slate-950 transition hover:scale-[1.02] hover:from-amber-200 hover:to-sky-300"
                >
                  Visit Website
                </a>
              </article>
            ))}
          </div>
        ) : (
          <div className="rounded-3xl border border-amber-300/25 bg-amber-300/10 p-6 text-center text-sm font-semibold text-amber-100">
            No verified listings in this category yet.
          </div>
        )}

        <p className="mt-6 rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3 text-center text-xs text-slate-400">
          Prototype widget view — built to fit inside a SmokyFans WordPress canvas.
        </p>
      </section>
    </main>
  );
}
