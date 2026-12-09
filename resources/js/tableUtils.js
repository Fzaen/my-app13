export const filterAndSortTableRows = (
    rows,
    search,
    sortState,
    valueForRow = (row, column) => row[column],
) => {
    const term = String(search ?? "")
        .trim()
        .toLocaleLowerCase("id-ID");
    const filteredRows = term
        ? rows.filter((row) =>
              Object.values(row).some((value) =>
                  String(value ?? "")
                      .toLocaleLowerCase("id-ID")
                      .includes(term),
              ),
          )
        : rows;

    if (!sortState?.column) {
        return filteredRows;
    }

    const multiplier = sortState.direction === "desc" ? -1 : 1;

    return [...filteredRows].sort((left, right) => {
        const leftValue = valueForRow(left, sortState.column);
        const rightValue = valueForRow(right, sortState.column);
        const leftEmpty =
            leftValue === null || leftValue === undefined || leftValue === "";
        const rightEmpty =
            rightValue === null ||
            rightValue === undefined ||
            rightValue === "";

        if (leftEmpty || rightEmpty) {
            return leftEmpty === rightEmpty ? 0 : leftEmpty ? 1 : -1;
        }

        const leftNumber = Number(leftValue);
        const rightNumber = Number(rightValue);

        if (Number.isFinite(leftNumber) && Number.isFinite(rightNumber)) {
            return (leftNumber - rightNumber) * multiplier;
        }

        return (
            String(leftValue).localeCompare(String(rightValue), "id-ID", {
                numeric: true,
                sensitivity: "base",
            }) * multiplier
        );
    });
};
