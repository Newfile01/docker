
from flask import Flask, jsonify, abort, make_response, request
from flask_httpauth import HTTPBasicAuth
import json
import os

auth = HTTPBasicAuth()
app = Flask(__name__)

student_age_file_path = os.environ.get(
    'STUDENT_AGE_FILE_PATH',
    '/data/student_age.json'
)

# Chargement des enregistrements
with open(student_age_file_path, 'r', encoding='utf-8') as file:
    student_age = json.load(file)

# Compatibilité avec l'ancien format JSON (dictionnaire)
if isinstance(student_age, dict):
    student_age = [
        {'name': name, 'age': age}
        for name, age in student_age.items()
    ]


@auth.get_password
def get_password(username):
    if username == 'toto':
        return 'python'
    return None


@auth.error_handler
def unauthorized():
    return make_response(
        jsonify({'error': 'Unauthorized access'}),
        401
    )


@app.route('/pozos/api/v1.0/get_student_ages', methods=['GET'])
@auth.login_required
def get_student_ages():
    return jsonify({'student_ages': student_age})


@app.route('/pozos/api/v1.0/get_student_ages/<student_name>', methods=['GET'])
@auth.login_required
def get_student_age(student_name):

    students = [
        student for student in student_age
        if student['name'].lower() == student_name.lower()
    ]

    if not students:
        return jsonify({'error': 'Eleve inexistant'}), 404

    return jsonify({'students': students})


@app.route('/pozos/api/v1.0/students', methods=['POST'])
@auth.login_required
def add_student():

    data = request.get_json()

    if not data:
        return jsonify({'error': 'Invalid JSON'}), 400

    name = data.get('name')
    age = data.get('age')

    if not name or age is None:
        return jsonify({'error': 'Name and age required'}), 400

    name = name.strip()

    if not name:
        return jsonify({'error': 'Name required'}), 400

    try:
        age = int(age)
    except (TypeError, ValueError):
        return jsonify({'error': 'Age must be an integer'}), 400

    if age < 1 or age > 120:
        return jsonify({'error': 'Invalid age'}), 400

    # Ajout sans remplacer les éventuels doublons
    student = {
        'name': name,
        'age': age
    }

    student_age.append(student)

    # Sauvegarde des enregistrements
    with open(student_age_file_path, 'w', encoding='utf-8') as file:
        json.dump(student_age, file, indent=4, ensure_ascii=False)

    return jsonify({
        'message': 'Student added',
        'student': student
    }), 201


@app.errorhandler(404)
def not_found(error):
    return make_response(
        jsonify({'error': 'Eleve inexistant'}),
        404
    )


if __name__ == '__main__':
    app.run(debug=True, host='0.0.0.0')
