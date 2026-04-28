import datetime
import json
from collections import defaultdict

import mysql.connector

# Database connection details
DB_CONFIG = {
    "host": "127.0.0.1",
    "database": "gesco_eco",
    "user": "root",
    "password": "",  # Mot de passe vide comme trouvé dans C:/wamp64/www/1gesco/config/db.php
}


def get_db_connection():
    """
    Establishes and returns a database connection.
    Returns None if connection fails.
    """
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        if conn.is_connected():
            print("Connexion à la base de données MySQL réussie.")
            return conn
    except mysql.connector.Error as err:
        print(f"Erreur lors de la connexion à MySQL: {err}")
    return None


def fetch_notes(conn):
    """
    Fetches all notes, ordered by student, subject, and date.
    Assumes 'notes' table has 'eleve_id', 'matiere_id', 'note', 'date_evaluation'.
    """
    notes = []
    if conn:
        try:
            cursor = conn.cursor(dictionary=True)
            cursor.execute(
                "SELECT eleve_id, matiere_id, note, date_evaluation FROM notes ORDER BY eleve_id, matiere_id, date_evaluation ASC"
            )
            notes = cursor.fetchall()
            cursor.close()
        except mysql.connector.Error as err:
            print(f"Erreur lors de la récupération des notes: {err}")
    return notes


def get_student_and_subject_names(conn):
    """
    Fetches student names and subject names from their respective tables.
    Returns dictionaries mapping IDs to names. If tables/columns are not found,
    it gracefully handles the error and returns empty dictionaries.
    Assumes 'eleves' table has 'id' and 'nom', and 'matieres' table has 'id' and 'nom_matiere'.
    """
    student_names = {}
    subject_names = {}

    if conn:
        try:
            cursor = conn.cursor(dictionary=True)
            # Fetch student names
            cursor.execute("SELECT id, nom FROM eleves")
            for row in cursor.fetchall():
                student_names[row["id"]] = row["nom"]

            # Fetch subject names
            cursor.execute("SELECT id, nom_matiere FROM matieres")
            for row in cursor.fetchall():
                subject_names[row["id"]] = row["nom_matiere"]

            cursor.close()
        except mysql.connector.Error as err:
            print(
                f"Avertissement: Impossible de récupérer les noms d'élèves ou de matières. Utilisation des IDs. Erreur: {err}"
            )
            # Continue with empty dictionaries if tables/columns don't match
    return student_names, subject_names


def analyze_trends(notes, student_names, subject_names):
    """
    Analyzes trends for each student in each subject based on their notes.
    Generates alert messages for students needing help.
    """
    student_subject_notes = defaultdict(lambda: defaultdict(list))
    for note_entry in notes:
        student_subject_notes[note_entry["eleve_id"]][note_entry["matiere_id"]].append(
            note_entry["note"]
        )

    alerts = []

    # Threshold for significant decline (e.g., average drop of 3 points or more over multiple notes)
    DECLINE_THRESHOLD = 3
    # Threshold for a single very low note
    LOW_NOTE_THRESHOLD = 7

    for eleve_id, subjects in student_subject_notes.items():
        actual_student_name = student_names.get(eleve_id, f"Élève {eleve_id}")

        for matiere_id, grades in subjects.items():
            actual_subject_name = subject_names.get(matiere_id, f"Matière {matiere_id}")

            if (
                len(grades) >= 3
            ):  # Need at least three notes for a more robust trend analysis
                # Compare the average of the first two notes with the average of the last two notes
                initial_avg = (grades[0] + grades[1]) / 2
                final_avg = (grades[-2] + grades[-1]) / 2

                if (initial_avg - final_avg) >= DECLINE_THRESHOLD:
                    alerts.append(
                        f"L'élève {actual_student_name} a besoin d'aide immédiate en {actual_subject_name}"
                    )

                # Also check for a general low performance even without a steep decline
                if all(
                    g < LOW_NOTE_THRESHOLD for g in grades[-2:]
                ):  # Last two notes are consistently low
                    if (
                        f"L'élève {actual_student_name} a besoin d'aide immédiate en {actual_subject_name}"
                        not in alerts
                    ):
                        alerts.append(
                            f"L'élève {actual_student_name} a des difficultés persistantes en {actual_subject_name}"
                        )
            elif len(grades) == 2:  # Only two notes, check a simple drop
                if (grades[0] - grades[1]) >= DECLINE_THRESHOLD:
                    alerts.append(
                        f"L'élève {actual_student_name} a besoin d'aide immédiate en {actual_subject_name}"
                    )
                elif grades[1] < LOW_NOTE_THRESHOLD:  # If the last note is very low
                    if (
                        f"L'élève {actual_student_name} a besoin d'aide immédiate en {actual_subject_name}"
                        not in alerts
                    ):
                        alerts.append(
                            f"L'élève {actual_student_name} a une note très basse en {actual_subject_name} ({grades[1]}/20)"
                        )
            elif len(grades) == 1 and grades[0] < LOW_NOTE_THRESHOLD:  # Single low note
                alerts.append(
                    f"L'élève {actual_student_name} a une note très basse en {actual_subject_name} ({grades[0]}/20)"
                )

    return alerts


def main():
    conn = get_db_connection()
    if conn:
        notes = fetch_notes(conn)
        student_names, subject_names = get_student_and_subject_names(conn)
        conn.close()

        alerts = analyze_trends(notes, student_names, subject_names)

        # Create intelligence.json
        intelligence_data = {"alerts": alerts}
        output_file = "intelligence.json"
        try:
            with open(output_file, "w", encoding="utf-8") as f:
                json.dump(intelligence_data, f, ensure_ascii=False, indent=4)
            print(f"Données d'intelligence sauvegardées dans {output_file}")
        except IOError as e:
            print(
                f"Erreur lors de la sauvegarde des données d'intelligence dans {output_file}: {e}"
            )
    else:
        print(
            "Impossible d'établir la connexion à la base de données. L'analyse est annulée."
        )


if __name__ == "__main__":
    # Ensure you have the mysql-connector-python library installed:
    # pip install mysql-connector-python
    main()
