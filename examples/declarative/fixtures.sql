CREATE TEMP TABLE example_contracts (
    id integer PRIMARY KEY,
    kind text NOT NULL,
    department_id integer NOT NULL,
    started_on date NOT NULL,
    ended_on date
);

INSERT INTO example_contracts VALUES
    (1, 'exclusive', 10, DATE '2026-01-02', NULL),
    (2, 'standard', 20, DATE '2026-01-01', DATE '2026-01-02'),
    (3, 'exclusive', 20, DATE '2026-01-03', DATE '2026-01-03');

CREATE TEMP TABLE example_status_events (
    id integer PRIMARY KEY,
    item_id integer NOT NULL,
    status_id integer NOT NULL,
    changed_at timestamptz NOT NULL
);

INSERT INTO example_status_events VALUES
    (1, 1, 1, TIMESTAMPTZ '2026-01-01 00:00:00+00'),
    (2, 1, 2, TIMESTAMPTZ '2026-01-02 00:00:00+00');
