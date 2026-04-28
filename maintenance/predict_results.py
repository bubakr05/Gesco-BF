import json
from datetime import datetime, timedelta

import pandas as pd


def analyze_student_progress(notes_file="notes.csv", output_file="ai_results.json"):
    """
    Analyzes student progress from a notes file, identifies students with a downward trend,
    and saves the results to a JSON file.

    Args:
        notes_file (str): Path to the CSV file containing student grades.
                          Expected columns: 'student_id', 'date', 'grade'.
        output_file (str): Path to the JSON file to save the analysis results.
    """
    try:
        # Load the notes data
        df_notes = pd.read_csv(notes_file)
    except FileNotFoundError:
        print(f"Error: The file {notes_file} was not found.")
        return
    except Exception as e:
        print(f"An error occurred while reading {notes_file}: {e}")
        return

    # Ensure date column is in datetime format
    df_notes["date"] = pd.to_datetime(df_notes["date"])

    # Define the timeframe for analysis (last 3 months)
    # Use the latest date available in the dataset as the end date for context
    end_date = df_notes["date"].max()
    start_date = end_date - timedelta(days=90)  # Approximately 3 months

    # Filter data for the last 3 months
    df_recent_notes = df_notes[
        (df_notes["date"] >= start_date) & (df_notes["date"] <= end_date)
    ].copy()

    # Sort by student and date to ensure correct order for trend analysis
    df_recent_notes.sort_values(by=["student_id", "date"], inplace=True)

    # Calculate the trend for each student
    # We'll use a rolling window of 3 to check for a decreasing trend.
    # A more robust approach might involve linear regression, but for simplicity,
    # we'll check if each subsequent grade in a small window is lower.

    results = {}
    for student_id, group in df_recent_notes.groupby("student_id"):
        grades = group["grade"].tolist()
        dates = group["date"].tolist()

        status = "Normal"
        # Check for a strictly decreasing trend over the last 3 recorded grades
        # This condition assumes at least 3 grades are available for trend detection
        if len(grades) >= 3:
            # Check the last three grades
            for i in range(len(grades) - 2):
                if grades[i] > grades[i + 1] and grades[i + 1] > grades[i + 2]:
                    status = "Priorité Rouge"
                    break  # Found a decreasing trend, no need to check further for this student

        results[student_id] = {
            "status": status,
            # Convert datetime objects to ISO format strings for JSON serialization
            "grades_last_3_months": [
                (date.isoformat(), grade) for date, grade in zip(dates, grades)
            ],
        }

    # Save the results to a JSON file
    try:
        with open(output_file, "w", encoding="utf-8") as f:
            json.dump(results, f, indent=4, ensure_ascii=False)
        print(f"Analysis complete. Results saved to {output_file}")
    except Exception as e:
        print(f"An error occurred while writing to {output_file}: {e}")


if __name__ == "__main__":
    # Example usage:
    # Create a dummy notes.csv for demonstration if it doesn't exist
    try:
        with open("notes.csv", "x") as f:
            f.write("student_id,date,grade\n")
            f.write("student_001,2023-10-01,15\n")
            f.write("student_001,2023-11-01,14\n")
            f.write("student_001,2023-12-01,13\n")  # Descending trend for student_001
            f.write("student_001,2024-01-15,16\n")  # Improvement after trend
            f.write("student_002,2023-10-15,18\n")
            f.write("student_002,2023-11-10,17\n")
            f.write("student_002,2023-12-05,16\n")  # Descending trend for student_002
            f.write("student_003,2023-11-20,12\n")
            f.write("student_003,2023-12-15,13\n")
            f.write("student_003,2024-01-10,11\n")  # No strict descending trend of 3
            f.write("student_004,2023-10-05,20\n")
            f.write("student_004,2023-11-05,19\n")
            f.write("student_004,2023-12-05,18\n")  # Descending trend for student_004
            f.write("student_004,2024-01-05,17\n")
            f.write("student_005,2024-01-01,10\n")  # Only one entry
            f.write("student_005,2024-01-15,11\n")  # Two entries

        print("Created dummy 'notes.csv' for demonstration.")
    except FileExistsError:
        print("'notes.csv' already exists. Using existing file.")
    except Exception as e:
        print(f"Could not create dummy 'notes.csv': {e}")

    analyze_student_progress()
